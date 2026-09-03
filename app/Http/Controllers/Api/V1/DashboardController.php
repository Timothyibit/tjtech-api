<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Order;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function stats(Request $request)
    {
        try {
            $cleanDate = function ($dateString) {
                if (!$dateString || $dateString === 'null' || $dateString === 'undefined') {
                    return null;
                }
                return str_replace('"', '', $dateString);
            };

            $rawStart = $cleanDate($request->start);
            $rawEnd = $cleanDate($request->end);

            $end = $rawEnd ? Carbon::parse($rawEnd)->endOfDay() : Carbon::now()->endOfDay();
            $start = $rawStart ? Carbon::parse($rawStart)->startOfDay() : clone $end->copy()->subDays(14)->startOfDay();

            $diffInDays = $start->diffInDays($end) ?: 1;
            $prevEnd = clone $start->copy()->subSecond();
            $prevStart = clone $prevEnd->copy()->subDays($diffInDays)->startOfDay();

            $calculateVariation = function ($current, $previous) {
                if ($previous == 0) return $current > 0 ? 100 : 0;
                return (int) round((($current - $previous) / $previous) * 100);
            };

            $currentCustomers = User::whereBetween('created_at', [$start, $end])->count();
            $prevCustomers = User::whereBetween('created_at', [$prevStart, $prevEnd])->count();

            $currentOrders = Order::whereBetween('created_at', [$start, $end])->count();
            $prevOrders = Order::whereBetween('created_at', [$prevStart, $prevEnd])->count();

            // Calculate revenue strictly for paid and shipped orders
            $currentRevenue = Order::whereIn('status', ['paid', 'shipped'])
                ->whereBetween('created_at', [$start, $end])
                ->sum('total_amount');
                
            $prevRevenue = Order::whereIn('status', ['paid', 'shipped'])
                ->whereBetween('created_at', [$prevStart, $prevEnd])
                ->sum('total_amount');

            // Calculate conversions strictly for paid and shipped orders
            $currentPaidOrders = Order::whereIn('status', ['paid', 'shipped'])
                ->whereBetween('created_at', [$start, $end])
                ->count();
                
            $prevPaidOrders = Order::whereIn('status', ['paid', 'shipped'])
                ->whereBetween('created_at', [$prevStart, $prevEnd])
                ->count();

            $currentConversions = $currentOrders > 0 ? (int) round(($currentPaidOrders / $currentOrders) * 100) : 0;
            $prevConversions = $prevOrders > 0 ? (int) round(($prevPaidOrders / $prevOrders) * 100) : 0;

            return response()->json([
                'customers' => ['value' => $currentCustomers, 'variation' => $calculateVariation($currentCustomers, $prevCustomers)],
                'conversions' => ['value' => $currentConversions, 'variation' => $calculateVariation($currentConversions, $prevConversions)],
                'revenue' => ['value' => (float) $currentRevenue, 'variation' => $calculateVariation($currentRevenue, $prevRevenue)],
                'orders' => ['value' => $currentOrders, 'variation' => $calculateVariation($currentOrders, $prevOrders)]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'received_start' => $request->start,
                'received_end' => $request->end
            ], 500);
        }
    }

    public function chart(Request $request)
    {
        try {
            $cleanDate = function ($dateString) {
                if (!$dateString || $dateString === 'null' || $dateString === 'undefined') {
                    return null;
                }
                return str_replace('"', '', $dateString);
            };

            $rawStart = $cleanDate($request->start);
            $rawEnd = $cleanDate($request->end);
            $period = $request->input('period', 'daily');

            $end = $rawEnd ? Carbon::parse($rawEnd)->endOfDay() : Carbon::now()->endOfDay();
            $start = $rawStart ? Carbon::parse($rawStart)->startOfDay() : clone $end->copy()->subDays(30)->startOfDay();

            $chartData = [];
            $currentDate = clone $start;

            // Pre-fetch all successful orders to avoid slow looping database queries
            $orders = Order::whereIn('status', ['paid', 'shipped'])
                ->whereBetween('created_at', [$start, $end])
                ->get();

            while ($currentDate <= $end) {
                $dateString = '';
                $amount = 0;
                
                if ($period === 'monthly') {
                    $dateString = $currentDate->copy()->startOfMonth()->toDateString();
                    $amount = $orders->where('created_at', '>=', $currentDate->copy()->startOfMonth())
                                     ->where('created_at', '<=', $currentDate->copy()->endOfMonth())
                                     ->sum('total_amount');
                    $currentDate->addMonth();
                } elseif ($period === 'weekly') {
                    $dateString = $currentDate->copy()->startOfWeek()->toDateString();
                    $amount = $orders->where('created_at', '>=', $currentDate->copy()->startOfWeek())
                                     ->where('created_at', '<=', $currentDate->copy()->endOfWeek())
                                     ->sum('total_amount');
                    $currentDate->addWeek();
                } else { 
                    $dateString = $currentDate->toDateString();
                    $amount = $orders->filter(function($order) use ($currentDate) {
                        return $order->created_at->isSameDay($currentDate);
                    })->sum('total_amount');
                    $currentDate->addDay();
                }

                $chartData[] = [
                    'date' => $dateString,
                    'amount' => (float) $amount
                ];
            }

            return response()->json($chartData);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'received_start' => $request->start,
                'received_end' => $request->end,
                'period' => $request->period
            ], 500);
        }
    }

    public function sales(Request $request)
    {
        try {
            $cleanDate = function ($dateString) {
                if (!$dateString || $dateString === 'null' || $dateString === 'undefined') {
                    return null;
                }
                return str_replace('"', '', $dateString);
            };

            $rawStart = $cleanDate($request->start);
            $rawEnd = $cleanDate($request->end);

            $end = $rawEnd ? Carbon::parse($rawEnd)->endOfDay() : Carbon::now()->endOfDay();
            $start = $rawStart ? Carbon::parse($rawStart)->startOfDay() : clone $end->copy()->subDays(30)->startOfDay();
        
            $sales = Order::with('user')
                ->whereBetween('created_at', [$start, $end])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(function ($order) {
                    return [
                        'id' => (string) $order->id,
                        'date' => $order->created_at->toISOString(),
                        'status' => $order->status,
                        'customer_email' => $order->customer_email ?? 'internal@tjtech.com',
                        'amount' => (float) $order->total_amount
                    ];
                });

            return response()->json($sales);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}