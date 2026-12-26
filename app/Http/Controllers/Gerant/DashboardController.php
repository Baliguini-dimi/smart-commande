<?php

namespace App\Http\Controllers\Gerant;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Dish;
use App\Services\StatsService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private const PERIODS = [7 => '7 jours', 30 => '30 jours', 90 => '3 mois', 365 => '12 mois'];

    public function __construct(private StatsService $stats) {}

    /** Everyone lands on the screen of their own job. */
    public function index(Request $request)
    {
        return match ($request->user()->role) {
            Role::Kitchen => redirect()->route('gerant.kitchen'),
            Role::Cashier => redirect()->route('gerant.cash'),
            Role::Waiter => redirect()->route('gerant.orders.index'),
            default => $this->overview($request),
        };
    }

    public function analytics(Request $request)
    {
        $days = (int) $request->query('jours', 30);
        $days = isset(self::PERIODS[$days]) ? $days : 30;

        return view('gerant.analytics', [
            'periods' => self::PERIODS,
            'report' => $this->stats->report($request->user()->restaurant, $days),
        ]);
    }

    public function activity(Request $request)
    {
        return view('gerant.activity', [
            'logs' => ActivityLog::where('restaurant_id', $request->user()->restaurant_id)->latest('id')->simplePaginate(30),
        ]);
    }

    private function overview(Request $request)
    {
        $restaurant = $request->user()->restaurant;
        $now = CarbonImmutable::now();
        $today = CarbonImmutable::today();

        return view('gerant.dashboard', [
            'restaurant' => $restaurant,
            'today' => $this->stats->summary($restaurant, $today, $now),
            'lastWeek' => $this->stats->summary($restaurant, $today->subWeek(), $now->subWeek()),
            'hours' => $this->stats->byHour($restaurant, $today, $now),
            'topDishes' => $this->stats->topDishes($restaurant, $today, $now),
            'openOrders' => $restaurant->orders()->whereIn('status', OrderStatus::open())->oldest()->take(8)->get(),
            'openCount' => $restaurant->orders()->whereIn('status', OrderStatus::open())->count(),
            'unpaid' => $restaurant->orders()->where('status', 'served')->where('payment_status', 'pending')
                ->selectRaw('COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total')->toBase()->first(),
            'cash' => $restaurant->openCashSession(),
            'reservations' => $restaurant->reservations()->whereIn('status', ['pending', 'confirmed'])
                ->where('reserved_at', '>=', $today)->orderBy('reserved_at')->take(4)->get(),
            'soldOut' => Dish::where('is_available', false)
                ->whereHas('category.menu', fn ($menu) => $menu->where('restaurant_id', $restaurant->id))
                ->pluck('name'),
        ]);
    }
}
