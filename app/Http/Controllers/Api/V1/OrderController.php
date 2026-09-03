<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\PaystackService;
use App\Services\FlutterwaveService;
use App\Services\SquadService;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    protected $paystack;
    protected $flutterwave;
    protected $squad;

    public function __construct(PaystackService $paystack, FlutterwaveService $flutterwave, SquadService $squad)
    {
        $this->paystack = $paystack;
        $this->flutterwave = $flutterwave;
        $this->squad = $squad;
    }

    public function verify(Request $request)
    {
        $request->validate([
            'reference' => 'required|string'
        ]);

        $reference = $request->reference;

        // 1. Try Paystack
        $paystackData = $this->paystack->verifyTransaction($reference);
        if ($paystackData) {
            return $this->markOrderAsPaid($reference);
        }

        // 2. Try Flutterwave
        $flutterwaveData = $this->flutterwave->verifyTransaction($reference);
        if ($flutterwaveData) {
            return $this->markOrderAsPaid($flutterwaveData['tx_ref']);
        }

        // 3. Try Squad
        $squadData = $this->squad->verifyTransaction($reference);
        if ($squadData) {
            return $this->markOrderAsPaid($reference);
        }

        return response()->json([
            'status' => 'error', 
            'message' => 'Payment verification failed. No valid transaction found on any gateway.'
        ], 400);
    }

    private function markOrderAsPaid($reference)
    {
        $order = Order::where('reference_number', $reference)->first();
            
        if ($order && $order->status === 'pending') {
            $order->update(['status' => 'paid']);
        }
        return response()->json(['status' => 'success', 'order' => $order]);
    }

    public function index(Request $request)
    {
        $orders = Order::with('items.product')
            ->where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($orders);
    }

    public function checkout(Request $request)
    {
        $request->validate([
            'customer.name' => 'required|string|max:255',
            'customer.email' => 'required|email',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'gateway' => 'required|in:paystack,flutterwave,squad'
        ]);

        try {
            $paymentUrl = DB::transaction(function () use ($request) {
                
                // 1. Let Laravel automatically resolve the user from the secure session cookie
                $user = $request->user();
                if (!$user) {
                    throw new \Exception("Authentication required. Please log in to complete your purchase.");
                }

                // 2. COMPULSORY EMAIL LOGIC
                $formEmail = $request->customer['email'];

                // If GitHub hid their email (it's null), permanently save the form email to their profile.
                if (!$user->email) {
                    $user->update(['email' => $formEmail]);
                }

                // ALWAYS use the exact email typed into the checkout form for this specific order record
                $billingCustomer = [
                    'name' => $request->customer['name'],
                    'email' => $formEmail, 
                    'phone' => $request->customer['phone'] ?? null
                ];

                $totalAmount = 0;
                $orderCurrency = 'USD'; 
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

                // 3. Create Order tied strictly to the authenticated user ID
                $order = Order::create([
                    'user_id' => $user->id,
                    'reference_number' => 'TJT' . strtoupper(uniqid()) . time(), 
                    'status' => 'pending',
                    'total_amount' => $totalAmount,
                    'currency' => $orderCurrency,
                    'customer_name' => $billingCustomer['name'],
                    'customer_email' => $billingCustomer['email'],
                    'customer_phone' => $billingCustomer['phone']
                ]);

                foreach ($validatedItems as $vItem) {
                    $order->items()->create($vItem);
                }

                // 4. Route to the selected Gateway using the locked billing customer array
                if ($request->gateway === 'paystack') {
                    return $this->paystack->initializeTransaction($order, $billingCustomer);
                } elseif ($request->gateway === 'squad') {
                    return $this->squad->initializeTransaction($order, $billingCustomer);
                } else {
                    return $this->flutterwave->initializeTransaction($order, $billingCustomer);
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