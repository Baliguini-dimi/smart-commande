<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Restaurant;
use App\Models\Subscription;
use Carbon\CarbonImmutable;

class DashboardController extends Controller
{
    public function index()
    {
        $month = CarbonImmutable::now()->startOfMonth();
        $paid = Subscription::whereIn('status', ['active', 'expired']);
        $revenue = (clone $paid)->where('created_at', '>=', $month->subMonths(11))->get(['created_at', 'amount_paid'])
            ->groupBy(fn ($subscription) => $subscription->created_at->format('Y-m'))
            ->map->sum('amount_paid');

        return view('admin.dashboard', [
            'totalRestaurants' => Restaurant::count(),
            'activeRestaurants' => Restaurant::openToPublic()->count(),
            'monthOrders' => Order::where('created_at', '>=', $month)->count(),
            'monthRevenue' => (int) ($revenue[$month->format('Y-m')] ?? 0),
            'revenue' => collect(range(11, 0))->map(fn (int $back) => $month->subMonths($back))->map(fn (CarbonImmutable $date) => [
                'label' => $date->locale('fr')->isoFormat('MMM'),
                'title' => $date->locale('fr')->isoFormat('MMMM YYYY'),
                'value' => (int) ($revenue[$date->format('Y-m')] ?? 0),
            ]),
            'expiring' => Restaurant::with('user')->where('is_active', true)
                ->whereBetween('subscription_expires_at', [now()->subDays(15), now()->addDays(10)])
                ->orderBy('subscription_expires_at')->take(10)->get(),
            'plans' => Plan::withCount('restaurants')->orderByDesc('is_active')->orderBy('price_monthly')->get(),
            'trialPlan' => Plan::forTrial(),
        ]);
    }
}
