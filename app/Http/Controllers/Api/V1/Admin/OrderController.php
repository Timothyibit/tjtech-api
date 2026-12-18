<?php

namespace App\Http\Controllers\Api\V1\Admin;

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
    public function stats(Request $request)
    {
        $total_orders = Order::count();
        $successful_orders = Order::whereIn('status', ['paid', 'processing', 'shipped'])->count();
        $cancelled_orders = Order::where('status', 'cancelled')->count();
        $refunded_orders = Order::where('status', 'refunded')->count();

        $revenue_usd = Order::whereIn('status', ['paid', 'processing', 'shipped'])
            ->where('currency', 'USD')
            ->sum('total_amount');

        $revenue_ngn = Order::whereIn('status', ['paid', 'processing', 'shipped'])
            ->where('currency', 'NGN')
            ->sum('total_amount');

        $refunded_usd = Order::where('status', 'refunded')
            ->where('currency', 'USD')
            ->sum(DB::raw('COALESCE(refund_amount, total_amount)'));

        $refunded_ngn = Order::where('status', 'refunded')
            ->where('currency', 'NGN')
            ->sum(DB::raw('COALESCE(refund_amount, total_amount)'));

        return response()->json([
            'total_orders' => $total_orders,
            'successful_orders' => $successful_orders,
            'cancelled_orders' => $cancelled_orders,
            'refunded_orders' => $refunded_orders,
            'revenue_usd' => (float) $revenue_usd,
            'revenue_ngn' => (float) $revenue_ngn,
            'refunded_usd' => (float) $refunded_usd,
            'refunded_ngn' => (float) $refunded_ngn,
        ]);
    }

    public function index(Request $request)
    {
        $orders = Order::with(['user', 'items.product'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($orders);
    }

    public function show($id)
    {
        $order = Order::with(['user', 'items.product', 'cancelledByUser:id,name,email', 'refundedByUser:id,name,email'])->findOrFail($id);
        return response()->json($order);
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|string|in:pending,paid,processing,shipped,cancelled,failed,refunded',
            'admin_note' => 'nullable|string|max:1000',
        ]);

        $order = Order::findOrFail($id);
        $updates = ['status' => $request->status];
        if ($request->filled('admin_note')) {
            $updates['admin_note'] = $request->admin_note;
        }
        $order->update($updates);

        return response()->json([
            'status' => 'success',
            'message' => 'Order status updated',
            'order' => $order->fresh(['user', 'items.product']),
        ]);
    }

    public function cancel(Request $request, $id)
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:1000',
        ]);

        $order = Order::with('items.product')->findOrFail($id);

        if (in_array($order->status, ['cancelled', 'refunded'], true)) {
            return response()->json([
                'status' => 'error',
                'message' => "Order is already {$order->status}.",
            ], 422);
        }

        DB::transaction(function () use ($order, $validated, $request) {
            foreach ($order->items as $item) {
                if ($item->product && !is_null($item->product->stock_quantity)) {
                    Product::where('id', $item->product_id)->increment('stock_quantity', (int) $item->quantity);
                }
            }

            $order->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancelled_reason' => $validated['reason'] ?? 'Cancelled by administrator',
                'cancelled_by' => $request->user()->id,
            ]);
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Order cancelled successfully.',
            'order' => $order->fresh(['user', 'items.product']),
        ]);
    }

    public function refund(Request $request, $id, PaystackService $paystack, FlutterwaveService $flutterwave, SquadService $squad)
    {
        $order = Order::with('items.product')->findOrFail($id);

        $validated = $request->validate([
            'amount' => 'nullable|numeric|min:0.01',
            'reason' => 'nullable|string|max:1000',
            'process_gateway' => 'nullable|boolean',
        ]);

        if ($order->status === 'refunded') {
            return response()->json([
                'status' => 'error',
                'message' => 'Order has already been refunded.',
            ], 422);
        }

        $refundAmount = isset($validated['amount']) ? (float) $validated['amount'] : (float) $order->total_amount;
        if ($refundAmount > (float) $order->total_amount) {
            return response()->json([
                'status' => 'error',
                'message' => 'Refund amount cannot exceed total order amount.',
            ], 422);
        }

        $gatewayResult = [
            'success' => false,
            'skipped' => true,
            'message' => 'Manual ledger refund recorded.',
            'reference' => null,
        ];

        $shouldTryGateway = ($validated['process_gateway'] ?? true) && !empty($order->payment_gateway);
        if ($shouldTryGateway) {
            $ref = $order->gateway_reference ?: $order->reference_number;
            if ($order->payment_gateway === 'paystack') {
                $gatewayResult = $paystack->refundTransaction($ref, $refundAmount, $validated['reason'] ?? null);
            } elseif ($order->payment_gateway === 'flutterwave') {
                $gatewayResult = $flutterwave->refundTransaction($ref, $refundAmount, $validated['reason'] ?? null);
            } elseif ($order->payment_gateway === 'squad') {
                $gatewayResult = $squad->refundTransaction($ref, $refundAmount, $validated['reason'] ?? null);
            }
        }

        $wasPreviouslyCancelled = $order->status === 'cancelled';

        DB::transaction(function () use ($order, $refundAmount, $validated, $gatewayResult, $wasPreviouslyCancelled, $request) {
            if (!$wasPreviouslyCancelled) {
                foreach ($order->items as $item) {
                    if ($item->product && !is_null($item->product->stock_quantity)) {
                        Product::where('id', $item->product_id)->increment('stock_quantity', (int) $item->quantity);
                    }
                }
            }

            $order->update([
                'status' => 'refunded',
                'refunded_at' => now(),
                'refund_amount' => $refundAmount,
                'refund_reason' => $validated['reason'] ?? 'Refund processed by administrator',
                'refund_reference' => $gatewayResult['reference'] ?? ('REF-' . strtoupper(uniqid())),
                'refunded_by' => $request->user()->id,
            ]);
        });

        return response()->json([
            'status' => 'success',
            'message' => $gatewayResult['success']
                ? 'Refund processed via gateway and ledger updated.'
                : 'Order marked as refunded in ledger.',
            'gateway_result' => $gatewayResult,
            'order' => $order->fresh(['user', 'items.product']),
        ]);
    }
}
