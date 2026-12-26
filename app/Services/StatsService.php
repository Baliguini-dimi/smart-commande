<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Restaurant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Sales are counted on the day the money came in. Refunded and unpaid orders are left out. */
class StatsService
{
    /** @return array{sales: int, orders: int, basket: int} */
    public function summary(Restaurant $restaurant, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $row = $this->paid($restaurant, $from, $to)
            ->selectRaw('COALESCE(SUM(total_amount), 0) as sales, COUNT(*) as orders')
            ->toBase()
            ->first();

        return [
            'sales' => (int) $row->sales,
            'orders' => (int) $row->orders,
            'basket' => $row->orders ? (int) round($row->sales / $row->orders) : 0,
        ];
    }

    /** Percentage of change, or null when there is nothing to compare with. */
    public static function change(int $current, int $previous): ?int
    {
        return $previous > 0 ? (int) round(($current - $previous) * 100 / $previous) : null;
    }

    public function report(Restaurant $restaurant, int $days): array
    {
        $to = CarbonImmutable::now();
        $from = CarbonImmutable::today()->subDays($days - 1);
        // Same elapsed time just before, so an unfinished day is compared fairly.
        $previousFrom = $from->subDays($days);
        $previousTo = $to->subDays($days);

        return [
            'days' => $days,
            'current' => $this->summary($restaurant, $from, $to),
            'previous' => $this->summary($restaurant, $previousFrom, $previousTo),
            'cancelled' => $restaurant->orders()->whereBetween('cancelled_at', [$from, $to])->count(),
            'preparation' => $this->preparationMinutes($restaurant, $from, $to),
            'sales' => $this->salesOverTime($restaurant, $from, $to, $days),
            'hours' => $this->byHour($restaurant, $from, $to),
            'dishes' => $this->topDishes($restaurant, $from, $to, 10),
            'methods' => $this->grouped($restaurant, $from, $to, 'payment_method', fn ($value) => PaymentMethod::tryFrom((string) $value)?->label() ?? 'Autre'),
            'types' => $this->grouped($restaurant, $from, $to, 'type', fn ($value) => OrderType::from($value)->label()),
            'team' => $this->byWaiter($restaurant, $from, $to),
        ];
    }

    public function byHour(Restaurant $restaurant, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $hour = DB::getDriverName() === 'sqlite' ? "CAST(strftime('%H', created_at) AS INTEGER)" : 'HOUR(created_at)';
        $counts = $restaurant->orders()
            ->whereBetween('created_at', [$from, $to])
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->selectRaw("$hour as hour, COUNT(*) as total")
            ->groupBy('hour')
            ->toBase()
            ->pluck('total', 'hour');

        if ($counts->isEmpty()) {
            return collect();
        }

        return collect(range(min(10, $counts->keys()->min()), max(22, $counts->keys()->max())))
            ->map(fn (int $value) => ['label' => $value.' h', 'value' => (int) ($counts[$value] ?? 0)]);
    }

    public function topDishes(Restaurant $restaurant, CarbonImmutable $from, CarbonImmutable $to, int $limit = 5): Collection
    {
        return DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.restaurant_id', $restaurant->id)
            ->whereBetween('orders.created_at', [$from, $to])
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->selectRaw('order_items.dish_name as label, SUM(order_items.quantity) as value, SUM(order_items.subtotal) as amount')
            ->groupBy('order_items.dish_name')
            ->orderByDesc('value')
            ->take($limit)
            ->get()
            ->map(fn ($row) => ['label' => $row->label, 'value' => (int) $row->value, 'amount' => (int) $row->amount]);
    }

    /** Day by day up to a month, then by week, then by month. */
    private function salesOverTime(Restaurant $restaurant, CarbonImmutable $from, CarbonImmutable $to, int $days): Collection
    {
        $daily = $this->paid($restaurant, $from, $to)
            ->selectRaw('DATE(paid_at) as day, SUM(total_amount) as total')
            ->groupBy('day')
            ->toBase()
            ->pluck('total', 'day');

        return collect(range(0, $days - 1))
            ->map(fn (int $offset) => $from->addDays($offset))
            ->groupBy(fn (CarbonImmutable $day) => match (true) {
                $days <= 31 => $day->toDateString(),
                $days <= 120 => $day->startOfWeek()->toDateString(),
                default => $day->format('Y-m'),
            })
            ->map(fn (Collection $group) => [
                'label' => $days > 120 ? $group->first()->locale('fr')->isoFormat('MMM') : $group->first()->format('d/m'),
                'title' => match (true) {
                    $days <= 31 => $group->first()->locale('fr')->isoFormat('dddd D MMMM'),
                    $days <= 120 => 'Du '.$group->first()->format('d/m').' au '.$group->last()->format('d/m'),
                    default => $group->first()->locale('fr')->isoFormat('MMMM YYYY'),
                },
                'value' => (int) $group->sum(fn (CarbonImmutable $day) => $daily[$day->toDateString()] ?? 0),
            ])
            ->values();
    }

    private function grouped(Restaurant $restaurant, CarbonImmutable $from, CarbonImmutable $to, string $column, callable $label): Collection
    {
        return $this->paid($restaurant, $from, $to)
            ->selectRaw("$column as name, SUM(total_amount) as total")
            ->groupBy($column)
            ->orderByDesc('total')
            ->toBase()
            ->get()
            ->map(fn ($row) => ['label' => $label($row->name), 'value' => (int) $row->total]);
    }

    private function byWaiter(Restaurant $restaurant, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return $this->paid($restaurant, $from, $to)
            ->join('users', 'users.id', '=', 'orders.taken_by')
            ->selectRaw('users.name as label, COUNT(*) as value, SUM(total_amount) as amount')
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('amount')
            ->take(8)
            ->toBase()
            ->get()
            ->map(fn ($row) => ['label' => $row->label, 'value' => (int) $row->value, 'amount' => (int) $row->amount]);
    }

    private function preparationMinutes(Restaurant $restaurant, CarbonImmutable $from, CarbonImmutable $to): ?int
    {
        $seconds = DB::getDriverName() === 'sqlite'
            ? "(strftime('%s', ready_at) - strftime('%s', created_at))"
            : 'TIMESTAMPDIFF(SECOND, created_at, ready_at)';
        $average = $restaurant->orders()
            ->whereBetween('created_at', [$from, $to])
            ->whereNotNull('ready_at')
            ->toBase()
            ->selectRaw("AVG($seconds) as average")
            ->value('average');

        return $average === null ? null : (int) round($average / 60);
    }

    /** @return HasMany<Order, Restaurant>|Builder<Order> */
    private function paid(Restaurant $restaurant, CarbonImmutable $from, CarbonImmutable $to): HasMany|Builder
    {
        return $restaurant->orders()->where('payment_status', 'paid')->where('status', '!=', OrderStatus::Cancelled->value)->whereBetween('paid_at', [$from, $to]);
    }
}
