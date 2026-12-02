<?php

namespace App\Http\Controllers\Api\V1\Admin; // Notice the Admin namespace here!

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;

class OrderController extends Controller
{
    // 1. Feeds the 4 KPI Cards at the top of the Admin Orders page
    public function stats(Request $request)
    {
        $total_orders = Order::count();
        $successful_orders = Order::whereIn('status', ['paid', 'shipped'])->count();
        
        $revenue_usd = Order::whereIn('status', ['paid', 'shipped'])
                            ->where('currency', 'USD')
                            ->sum('total_amount');
                            
        $revenue_ngn = Order::whereIn('status', ['paid', 'shipped'])
                            ->where('currency', 'NGN')
                            ->sum('total_amount');

        return response()->json([
            'total_orders' => $total_orders,
            'successful_orders' => $successful_orders,
            'revenue_usd' => (float) $revenue_usd,
            'revenue_ngn' => (float) $revenue_ngn,
        ]);
    }

    // 2. Feeds the main admin ledger table (showing EVERY customer)
    public function index(Request $request)
    {
        // Fetches all orders, including the attached user and product data
        $orders = Order::with(['user', 'items.product'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($orders);
    }

    public function show($id)
    {
        $order = Order::with(['user', 'items.product'])->findOrFail($id);
        return response()->json($order);
    }

    // 3. Allows you to manually change an order from 'paid' to 'shipped'
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|string|in:pending,paid,shipped,failed,refunded'
        ]);

        $order = Order::findOrFail($id);
        $order->update(['status' => $request->status]);

        return response()->json([
            'status' => 'success',
            'message' => 'Order status updated'
        ]);
    }
}