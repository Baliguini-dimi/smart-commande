<?php

namespace App\Services;

use App\Models\Dish;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * @param  array{items: array<int, array{dish_id: int, quantity: int, note?: string|null}>, payment_method: string, client_note?: string|null}  $data
     */
    public function place(Restaurant $restaurant, RestaurantTable $table, array $data): Order
    {
        // Prices always come from the database, and only from this restaurant's active menus.
        $dishes = Dish::whereIn('id', array_column($data['items'], 'dish_id'))
            ->where('is_available', true)
            ->whereHas('category.menu', fn ($menu) => $menu
                ->where('restaurant_id', $restaurant->id)
                ->where('is_active', true))
            ->get()
            ->keyBy('id');

        $lines = array_map(function (array $item) use ($dishes) {
            $dish = $dishes->get($item['dish_id']);

            if (! $dish) {
                throw ValidationException::withMessages([
                    'items' => "Un plat de votre panier n'est plus disponible. Actualisez le menu.",
                ]);
            }

            return [
                'dish_id' => $dish->id,
                'dish_name' => $dish->name,
                'quantity' => $item['quantity'],
                'unit_price' => (int) $dish->price,
                'subtotal' => (int) $dish->price * $item['quantity'],
                'note' => $item['note'] ?? null,
            ];
        }, array_values($data['items']));

        return DB::transaction(function () use ($restaurant, $table, $data, $lines) {
            $order = Order::create([
                'restaurant_id' => $restaurant->id,
                'restaurant_table_id' => $table->id,
                'table_number' => $table->number,
                'status' => 'pending',
                'total_amount' => array_sum(array_column($lines, 'subtotal')),
                'payment_method' => $data['payment_method'],
                'payment_status' => 'pending',
                'client_note' => $data['client_note'] ?? null,
            ]);
            $order->orderItems()->createMany($lines);

            return $order;
        });
    }

    public function getDashboardStats(Restaurant $restaurant): array
    {
        return [
            'today_orders' => $restaurant->orders()->where('created_at', '>=', today())->count(),
            'today_sales' => $this->paidSales($restaurant, today()),
            'pending_count' => $restaurant->orders()->where('status', 'pending')->count(),
        ];
    }

    public function getAnalytics(Restaurant $restaurant): array
    {
        $month = now()->startOfMonth();
        $statusCounts = $restaurant->orders()
            ->where('created_at', '>=', $month)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        return [
            'monthOrders' => array_sum($statusCounts),
            'monthSales' => $this->paidSales($restaurant, $month),
            'totalOrders' => $restaurant->orders()->count(),
            'activeTables' => $restaurant->tables()->where('is_active', true)->count(),
            'weeklyData' => $this->dailySales($restaurant, 7),
            'topDishes' => $this->getTopDishes($restaurant, $month),
            'statusCounts' => $statusCounts,
        ];
    }

    public function getTopDishes(Restaurant $restaurant, CarbonInterface $since, int $limit = 5): Collection
    {
        return DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.restaurant_id', $restaurant->id)
            ->where('orders.created_at', '>=', $since)
            ->selectRaw('order_items.dish_name, SUM(order_items.quantity) as total_quantity')
            ->groupBy('order_items.dish_name')
            ->orderByDesc('total_quantity')
            ->take($limit)
            ->get();
    }

    private function paidSales(Restaurant $restaurant, CarbonInterface $since): int
    {
        return (int) $restaurant->orders()
            ->where('created_at', '>=', $since)
            ->where('payment_status', 'paid')
            ->sum('total_amount');
    }

    /** Paid sales per day, days without sales included. */
    private function dailySales(Restaurant $restaurant, int $days): Collection
    {
        $start = today()->subDays($days - 1);
        $totals = $restaurant->orders()
            ->where('created_at', '>=', $start)
            ->where('payment_status', 'paid')
            ->selectRaw('DATE(created_at) as date, SUM(total_amount) as total')
            ->groupBy('date')
            ->pluck('total', 'date');

        return collect(range(0, $days - 1))->map(function (int $offset) use ($start, $totals) {
            $date = $start->copy()->addDays($offset)->toDateString();

            return (object) ['date' => $date, 'total' => (int) ($totals[$date] ?? 0)];
        });
    }
}
