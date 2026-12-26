<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Restaurant;
use App\Models\Subscription;

class DashboardController extends Controller
{
    public function index()
    {
        $month = now()->startOfMonth();
        $paid = Subscription::whereIn('status', ['active', 'expired']);

        return view('admin.dashboard', [
            'totalRestaurants' => Restaurant::count(),
            'activeRestaurants' => Restaurant::where('is_active', true)
                ->where('subscription_expires_at', '>', now())
                ->count(),
            'monthOrders' => Order::where('created_at', '>=', $month)->count(),
            'totalRevenue' => (clone $paid)->sum('amount_paid'),
            'monthRevenue' => (clone $paid)->where('created_at', '>=', $month)->sum('amount_paid'),
            'recentRestaurants' => Restaurant::with(['user', 'plan'])->latest()->take(10)->get(),
            'planStats' => Plan::withCount('restaurants')->get(),
        ]);
    }
}
