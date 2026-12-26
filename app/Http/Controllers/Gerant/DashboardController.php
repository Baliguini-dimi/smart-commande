<?php

namespace App\Http\Controllers\Gerant;

use App\Http\Controllers\Controller;
use App\Services\OrderService;

class DashboardController extends Controller
{
    public function __construct(private OrderService $orderService) {}

    public function index()
    {
        $restaurant = auth()->user()->restaurant;
        $stats = $this->orderService->getDashboardStats($restaurant);

        return view('gerant.dashboard', [
            'restaurant' => $restaurant,
            'stats' => $stats,
            'totalTables' => $restaurant->tables()->count(),
            'activeTables' => $restaurant->tables()->where('is_active', true)->count(),
            'recentOrders' => $restaurant->orders()
                ->whereIn('status', ['pending', 'preparing', 'ready'])
                ->with('orderItems')
                ->latest()
                ->take(10)
                ->get(),
            'topDishes' => $this->orderService->getTopDishes($restaurant, today()),
            'pendingOrdersCount' => $stats['pending_count'],
        ]);
    }

    public function analytics()
    {
        return view('gerant.analytics', $this->orderService->getAnalytics(auth()->user()->restaurant));
    }
}
