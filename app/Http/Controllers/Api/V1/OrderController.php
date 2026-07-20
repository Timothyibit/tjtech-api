<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\PaystackService;
use App\Services\FlutterwaveService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    protected $paystack;
    protected $flutterwave;

    public function __construct(PaystackService $paystack, FlutterwaveService $flutterwave)
    {
        $this->paystack = $paystack;
        $this->flutterwave = $flutterwave;
    }

    public function checkout(Request $request)
    {
        $request->validate([
            'customer.name' => 'required|string|max:255',
            'customer.email' => 'required|email',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'gateway' => 'required|in:paystack,flutterwave'
        ]);

        try {
            // DB Transaction: If anything fails, it rolls back automatically to prevent corrupted ledgers
            $paymentUrl = DB::transaction(function () use ($request) {
                
                // 1. Frictionless Auth (Resolves the foreign key constraint)
                $user = auth('sanctum')->user();
                if (!$user) {
                    $user = User::firstOrCreate(
                        ['email' => $request->customer['email']],
                        [
                            'name' => $request->customer['name'],
                            'password' => Hash::make(Str::random(16)) // Secure random password
                        ]
                    );
                }

                // 2. Fraud Prevention: Calculate totals from the Database, NOT the frontend
                $totalAmount = 0;
                $orderCurrency = 'USD'; // Default, will be overridden by the first product
                $validatedItems = [];

                foreach ($request->items as $index => $item) {
                    $product = Product::where('id', $item['id'])
                                      ->where('is_active', true)
                                      ->firstOrFail();

                    if ($index === 0) {
                        $orderCurrency = $product->currency;
                    } elseif ($product->currency !== $orderCurrency) {
                        throw new \Exception("Currency mismatch in cart. All items must use the same currency.");
                    }

                    $subtotal = $product->price * $item['quantity'];
                    $totalAmount += $subtotal;

                    $validatedItems[] = [
                        'product_id' => $product->id,
                        'quantity' => $item['quantity'],
                        'unit_price' => $product->price,
                        'subtotal' => $subtotal
                    ];
                }

                // 3. Create the Order Ledger Entry
                $order = Order::create([
                    'user_id' => $user->id,
                    'reference_number' => 'TJT-' . strtoupper(uniqid()) . '-' . time(),
                    'status' => 'pending',
                    'total_amount' => $totalAmount,
                    'currency' => $orderCurrency
                ]);

                // 4. Attach Items to Order
                foreach ($validatedItems as $vItem) {
                    $order->items()->create($vItem);
                }

                // 5. Initialize the selected Gateway
                if ($request->gateway === 'paystack') {
                    return $this->paystack->initializeTransaction($order, $request->customer);
                } else {
                    return $this->flutterwave->initializeTransaction($order, $request->customer);
                }
            });

            return response()->json([
                'status' => 'success',
                'payment_url' => $paymentUrl
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }
}