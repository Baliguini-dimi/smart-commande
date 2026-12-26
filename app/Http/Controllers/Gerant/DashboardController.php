<?php

namespace App\Http\Controllers\Gerant;

use App\Http\Controllers\Controller;
use App\Services\StatsService;

class DashboardController extends Controller
{
    public function __construct(private StatsService $stats) {}

    public function index()
    {
        $restaurant = auth()->user()->restaurant;
        $summary = $this->stats->getDashboardStats($restaurant);

        return view('gerant.dashboard', [
            'restaurant' => $restaurant,
            'stats' => $summary,
            'totalTables' => $restaurant->tables()->count(),
            'activeTables' => $restaurant->tables()->where('is_active', true)->count(),
            'recentOrders' => $restaurant->orders()
                ->whereIn('status', ['pending', 'preparing', 'ready'])
                ->with('orderItems')
                ->latest()
                ->take(10)
                ->get(),
            'topDishes' => $this->stats->getTopDishes($restaurant, today()),
            'pendingOrdersCount' => $summary['pending_count'],
        ]);
    }

    public function analytics()
    {
        return view('gerant.analytics', $this->stats->getAnalytics(auth()->user()->restaurant));
    }
}
