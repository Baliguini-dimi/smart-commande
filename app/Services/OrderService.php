<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\ActivityLog;
use App\Models\Dish;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private PaymentService $payments) {}

    /**
     * Creates an order from validated data. A table means "on site", whatever the request says.
     */
    public function place(Restaurant $restaurant, array $data, ?RestaurantTable $table = null, ?User $taker = null): Order
    {
        if (! $restaurant->is_taking_orders) {
            throw ValidationException::withMessages([
                'items' => 'Le restaurant ne prend plus de commande pour le moment.',
            ]);
        }

        $type = $table ? OrderType::DineIn : OrderType::from($data['type']);
        $delivery = $this->deliveryDetails($restaurant, $type, $data);
        $lines = $this->buildLines($restaurant, $data['items']);

        return DB::transaction(function () use ($restaurant, $table, $taker, $data, $type, $delivery, $lines) {
            $order = Order::create($delivery + [
                'restaurant_id' => $restaurant->id,
                'restaurant_table_id' => $table?->id,
                'table_number' => $table?->number,
                'type' => $type->value,
                'taken_by' => $taker?->id,
                'customer_name' => $data['customer_name'] ?? null,
                'customer_phone' => $data['customer_phone'] ?? null,
                'status' => OrderStatus::Pending->value,
                'total_amount' => array_sum(array_column($lines, 'subtotal')) + ($delivery['delivery_fee'] ?? 0),
                'payment_method' => $data['payment_method'],
                'payment_status' => 'pending',
                'client_note' => $data['client_note'] ?? null,
            ]);
            $order->orderItems()->createMany($lines);

            return $order;
        });
    }

    public function advance(Order $order, OrderStatus $next, User $user): Order
    {
        return DB::transaction(function () use ($order, $next, $user) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            // Two people may press the same button: the second one changes nothing.
            if ($order->status === $next->value) {
                return $order;
            }

            if (! in_array($next, $user->role->allowedStatuses(), true)
                || ! OrderStatus::from($order->status)->canBecome($next)) {
                throw ValidationException::withMessages(['status' => 'Ce changement n\'est pas possible pour cette commande.']);
            }

            $order->update(['status' => $next->value] + match ($next) {
                OrderStatus::Ready => ['ready_at' => now()],
                OrderStatus::Served => ['served_at' => now()],
                default => [],
            });

            return $order;
        });
    }

    public function cancel(Order $order, string $reason, User $user): Order
    {
        return DB::transaction(function () use ($order, $reason, $user) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if ($order->isCancelled()) {
                return $order;
            }

            if ($order->isPaid()) {
                $this->payments->refund($order, $user);
            }

            $order->refresh()->update([
                'status' => OrderStatus::Cancelled->value,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);
            ActivityLog::record('order.cancelled', "Commande #{$order->id} annulée : $reason", $order->restaurant_id);

            return $order;
        });
    }

    private function deliveryDetails(Restaurant $restaurant, OrderType $type, array $data): array
    {
        $accepted = match ($type) {
            OrderType::DineIn => true,
            OrderType::Takeaway => $restaurant->accepts_takeaway,
            OrderType::Delivery => $restaurant->accepts_delivery,
        };

        if (! $accepted) {
            throw ValidationException::withMessages(['type' => 'Ce restaurant ne propose pas ce type de commande.']);
        }

        if ($type !== OrderType::Delivery) {
            return [];
        }

        $zone = $restaurant->deliveryZones()->where('is_active', true)->find($data['delivery_zone_id'] ?? 0);

        if (! $zone) {
            throw ValidationException::withMessages(['delivery_zone_id' => 'Choisissez une zone de livraison.']);
        }

        return [
            'delivery_zone' => $zone->name,
            'delivery_address' => $data['delivery_address'],
            'delivery_fee' => $zone->fee,
        ];
    }

    /** Prices and names always come from the database, and only from this restaurant's active menus. */
    private function buildLines(Restaurant $restaurant, array $items): array
    {
        $dishes = Dish::whereIn('id', array_column($items, 'dish_id'))
            ->where('is_available', true)
            ->whereHas('category.menu', fn ($menu) => $menu
                ->where('restaurant_id', $restaurant->id)
                ->where('is_active', true))
            ->with('optionGroups.options')
            ->get()
            ->keyBy('id');

        return array_map(function (array $item) use ($dishes) {
            $dish = $dishes->get($item['dish_id']);

            if (! $dish) {
                throw ValidationException::withMessages([
                    'items' => "Un plat de votre panier n'est plus disponible. Actualisez le menu.",
                ]);
            }

            $options = $this->chosenOptions($dish, $item['options'] ?? []);
            $unitPrice = (int) $dish->price + array_sum(array_column($options, 'price'));

            return [
                'dish_id' => $dish->id,
                'dish_name' => $dish->name,
                'quantity' => $item['quantity'],
                'unit_price' => $unitPrice,
                'subtotal' => $unitPrice * $item['quantity'],
                'note' => $item['note'] ?? null,
                'options' => $options ?: null,
            ];
        }, array_values($items));
    }

    /**
     * @param  array<int, int>  $optionIds
     * @return array<int, array{group: string, name: string, price: int}>
     */
    private function chosenOptions(Dish $dish, array $optionIds): array
    {
        $optionIds = array_unique(array_map('intval', $optionIds));
        $chosen = [];

        foreach ($dish->optionGroups as $group) {
            $picked = $group->options->where('is_available', true)->whereIn('id', $optionIds);

            if ($picked->count() < $group->min_choices || $picked->count() > $group->max_choices) {
                throw ValidationException::withMessages([
                    'items' => "Vérifiez votre choix « {$group->name} » pour {$dish->name}.",
                ]);
            }

            foreach ($picked as $option) {
                $chosen[] = ['group' => $group->name, 'name' => $option->name, 'price' => $option->extra_price];
            }
        }

        if (count($chosen) !== count($optionIds)) {
            throw ValidationException::withMessages([
                'items' => "Une option choisie pour {$dish->name} n'est plus disponible.",
            ]);
        }

        return $chosen;
    }
}
