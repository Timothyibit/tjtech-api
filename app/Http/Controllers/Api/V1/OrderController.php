<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Services\FlutterwaveService;
use App\Services\PaystackService;
use App\Services\SquadService;
use Illuminate\Http\Request;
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
            'reference' => 'required|string',
        ]);

        $reference = $request->reference;

        $paystackData = $this->paystack->verifyTransaction($reference);
        if ($paystackData) {
            return $this->markOrderAsPaid($reference, 'paystack', (string) ($paystackData['reference'] ?? $reference));
        }

        $flutterwaveData = $this->flutterwave->verifyTransaction($reference);
        if ($flutterwaveData) {
            return $this->markOrderAsPaid(
                $flutterwaveData['tx_ref'],
                'flutterwave',
                (string) ($flutterwaveData['id'] ?? $reference)
            );
        }

        $squadData = $this->squad->verifyTransaction($reference);
        if ($squadData) {
            return $this->markOrderAsPaid($reference, 'squad', (string) ($squadData['transaction_ref'] ?? $reference));
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Payment verification failed. No valid transaction found on any gateway.',
        ], 400);
    }

    private function markOrderAsPaid(string $reference, ?string $gateway = null, ?string $gatewayRef = null)
    {
        $order = Order::where('reference_number', $reference)->first();

        if ($order && $order->status === 'pending') {
            $order->update([
                'status' => 'paid',
                'payment_gateway' => $gateway ?: $order->payment_gateway,
                'gateway_reference' => $gatewayRef ?: $order->gateway_reference,
            ]);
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
            'customer.email' => 'required|email|max:255',
            'customer.phone' => 'nullable|string|max:50',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'gateway' => 'required|in:paystack,flutterwave,squad',
        ]);

        try {
            $paymentUrl = DB::transaction(function () use ($request) {
                $user = $request->user();

                $billingCustomer = [
                    'name' => $request->customer['name'],
                    'email' => $request->customer['email'],
                    'phone' => $request->customer['phone'] ?? null,
                ];

                $totalAmount = 0;
                $orderCurrency = 'USD';
                $validatedItems = [];

                foreach ($request->items as $index => $item) {
                    $product = Product::where('id', $item['id'])
                        ->where('is_active', true)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ($index === 0) {
                        $orderCurrency = $product->currency;
                    } elseif ($product->currency !== $orderCurrency) {
                        throw new \Exception('Currency mismatch in cart. All items must use the same currency.');
                    }

                    $qty = (int) $item['quantity'];
                    if (!$product->effective_allow_quantity && $qty > 1) {
                        throw new \Exception("Single-unit license only: multiple quantities are disabled for {$product->name}.");
                    }

                    if (!is_null($product->stock_quantity)) {
                        if ($product->stock_quantity < $qty) {
                            throw new \Exception("Insufficient stock for {$product->name}. Available: {$product->stock_quantity}.");
                        }
                        $product->decrement('stock_quantity', $qty);
                    }

                    $subtotal = $product->price * $qty;
                    $totalAmount += $subtotal;

                    $validatedItems[] = [
                        'product_id' => $product->id,
                        'quantity' => $qty,
                        'unit_price' => $product->price,
                        'subtotal' => $subtotal,
                    ];
                }

                $order = Order::create([
                    'user_id' => $user->id,
                    'reference_number' => 'TJT' . strtoupper(uniqid()) . time(),
                    'status' => 'pending',
                    'total_amount' => $totalAmount,
                    'currency' => $orderCurrency,
                    'customer_name' => $billingCustomer['name'],
                    'customer_email' => $billingCustomer['email'],
                    'customer_phone' => $billingCustomer['phone'],
                    'payment_gateway' => $request->gateway,
                ]);

                foreach ($validatedItems as $vItem) {
                    $order->items()->create($vItem);
                }

                if ($request->gateway === 'paystack') {
                    return $this->paystack->initializeTransaction($order, $billingCustomer);
                }
                if ($request->gateway === 'squad') {
                    return $this->squad->initializeTransaction($order, $billingCustomer);
                }

                return $this->flutterwave->initializeTransaction($order, $billingCustomer);
            });

            return response()->json([
                'status' => 'success',
                'payment_url' => $paymentUrl,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
