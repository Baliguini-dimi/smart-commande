<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\CashSession;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Writes months of sales quickly, with the rhythm of a real place: meal times, weekends, a growing year. */
class DemoSales
{
    private const HOURS = [7 => 1, 8 => 2, 9 => 2, 10 => 2, 11 => 5, 12 => 14, 13 => 15, 14 => 8, 15 => 3, 16 => 2, 17 => 3, 18 => 6, 19 => 12, 20 => 15, 21 => 11, 22 => 4];

    private const WEEKDAYS = [1 => 0.75, 2 => 0.8, 3 => 0.9, 4 => 0.95, 5 => 1.25, 6 => 1.45, 7 => 1.3];

    private const METHODS = ['cash' => 46, 'wave' => 30, 'orange_money' => 14, 'mtn_momo' => 7, 'moov_money' => 3];

    private const NAMES = ['Aya', 'Kouadio', 'Aminata', 'Yao', 'Mariam', 'Koffi', 'Fatim', 'Jean-Marc', 'Nadia', 'Issouf', 'Clarisse', 'Bakary'];

    private const REASONS = ['Client parti avant le service', 'Erreur de saisie', 'Plat en rupture', 'Commande envoyée deux fois'];

    private array $dishes = [];

    private array $rows = ['orders' => [], 'order_items' => [], 'payments' => []];

    private array $tables;

    private array $zones;

    private int $orderId;

    /** @param list<User> $cashiers @param list<\App\Models\User> $waiters */
    public function __construct(private Restaurant $restaurant, private array $cashiers, private array $waiters)
    {
        $popularity = collect(DemoMenu::CARD)->flatten(1)->pluck(2, 0);
        $menu = $restaurant->menus()->with('categories.dishes')->first();

        foreach ($menu->categories as $category) {
            foreach ($category->dishes as $dish) {
                $this->dishes[$category->name][] = ['id' => $dish->id, 'name' => $dish->name, 'price' => (int) $dish->price, 'weight' => $popularity[$dish->name]];
            }
        }

        $this->tables = $restaurant->tables()->get(['id', 'number'])->toArray();
        $this->zones = $restaurant->deliveryZones()->get(['name', 'fee'])->toArray();
        $this->orderId = (int) Order::max('id');
    }

    public function year(int $perDay, int $days = 365): void
    {
        if (app()->runningUnitTests()) {
            [$perDay, $days] = [3, 5];
        }

        $now = CarbonImmutable::now();

        for ($back = $days - 1; $back >= 0; $back--) {
            $day = $now->startOfDay()->subDays($back);
            // Sales grow by a quarter over the year, with a busy December.
            $trend = 0.85 + 0.25 * (1 - $back / $days) + ($day->month === 12 ? 0.12 : 0);
            $orders = (int) round($perDay * $trend * self::WEEKDAYS[$day->dayOfWeekIso] * mt_rand(88, 112) / 100);
            $this->day($day, $now, $orders);

            if (count($this->rows['orders']) >= 400) {
                $this->flush();
            }
        }

        $this->flush();
        $this->liveService($now);
    }

    private function day(CarbonImmutable $day, CarbonImmutable $now, int $orders): void
    {
        $float = 50000;
        $cashier = $this->cashiers[array_rand($this->cashiers)];
        $isToday = $day->isSameDay($now);
        $session = CashSession::create([
            'restaurant_id' => $this->restaurant->id,
            'opened_by' => $cashier->id,
            'opening_float' => $float,
            'opened_at' => $isToday ? $now->min($day->setTime(6, 45)) : $day->setTime(6, 45),
        ]);
        $cash = $float;

        for ($index = 0; $index < $orders; $index++) {
            $time = $day->setTime($this->pick(self::HOURS), mt_rand(0, 59), mt_rand(0, 59));

            // The last half hour of today is written by liveService().
            if ($time->greaterThan($now->subMinutes(30))) {
                continue;
            }

            $cash += $this->order($time, $session->id, $cashier->id);
        }

        if (! $isToday) {
            $gap = mt_rand(1, 100) <= 85 ? 0 : [-2000, -1000, -500, 500, 1000][mt_rand(0, 4)];
            $session->update([
                'closed_by' => $cashier->id,
                'closed_at' => $day->setTime(23, mt_rand(10, 50)),
                'expected_amount' => $cash,
                'counted_amount' => $cash + $gap,
                'note' => $gap < 0 ? 'Monnaie rendue en trop' : null,
            ]);
        }
    }

    /** Adds one finished order and returns the cash it brought in. */
    private function order(CarbonImmutable $time, int $sessionId, int $cashierId): int
    {
        $id = ++$this->orderId;
        $type = $this->type();
        $cancelled = mt_rand(1, 1000) <= 22;
        $method = $this->pick(self::METHODS);
        $ready = $time->addMinutes(mt_rand(9, 27));
        $served = $ready->addMinutes(mt_rand(1, 6));
        $paidAt = $type['type'] === 'dine_in' ? $served->addMinutes(mt_rand(10, 40)) : $served;
        $paidAt = $paidAt->min(CarbonImmutable::now())->min($time->setTime(23, 5));
        [$items, $total] = $this->items($id, $time);
        $total += $type['delivery_fee'];

        $this->rows['orders'][] = $type + [
            'id' => $id,
            'public_id' => (string) Str::uuid(),
            'restaurant_id' => $this->restaurant->id,
            'status' => $cancelled ? 'cancelled' : 'served',
            'total_amount' => $total,
            'payment_method' => $method,
            'payment_status' => $cancelled ? 'pending' : 'paid',
            'paid_at' => $cancelled ? null : $paidAt,
            'client_note' => null,
            'ready_at' => $cancelled ? null : $ready,
            'served_at' => $cancelled ? null : $served,
            'cancelled_at' => $cancelled ? $time->addMinutes(4) : null,
            'cancel_reason' => $cancelled ? self::REASONS[array_rand(self::REASONS)] : null,
            'created_at' => $time,
            'updated_at' => $cancelled ? $time->addMinutes(4) : $paidAt,
        ];
        array_push($this->rows['order_items'], ...$items);

        if ($cancelled) {
            return 0;
        }

        $this->rows['payments'][] = [
            'order_id' => $id,
            'amount' => $total,
            'method' => $method,
            'status' => 'success',
            'cash_session_id' => $sessionId,
            'received_by' => $cashierId,
            'created_at' => $paidAt,
            'updated_at' => $paidAt,
        ];

        return $method === 'cash' ? $total : 0;
    }

    private function type(): array
    {
        $details = array_fill_keys(['restaurant_table_id', 'table_number', 'taken_by', 'customer_name', 'customer_phone', 'delivery_zone', 'delivery_address'], null)
            + ['type' => 'dine_in', 'delivery_fee' => 0];
        $draw = mt_rand(1, 100);

        if ($draw > 88 && $this->zones) {
            $zone = $this->zones[array_rand($this->zones)];

            return array_merge($details, $this->customer(), [
                'type' => 'delivery', 'delivery_zone' => $zone['name'], 'delivery_fee' => $zone['fee'],
                'delivery_address' => $zone['name'].', près de la pharmacie',
            ]);
        }

        if ($draw > 76 && $this->restaurant->accepts_takeaway) {
            return array_merge($details, $this->customer(), ['type' => 'takeaway']);
        }

        $table = $this->tables[array_rand($this->tables)];

        // A third of the tables order by themselves with the QR code.
        return array_merge($details, [
            'restaurant_table_id' => $table['id'],
            'table_number' => $table['number'],
            'taken_by' => mt_rand(1, 3) === 1 ? null : $this->waiters[array_rand($this->waiters)]->id,
        ]);
    }

    private function customer(): array
    {
        return ['customer_name' => self::NAMES[array_rand(self::NAMES)], 'customer_phone' => '05 00 00 '.sprintf('%02d %02d', mt_rand(0, 99), mt_rand(0, 99))];
    }

    /** @return array{0: list<array>, 1: int} */
    private function items(int $orderId, CarbonImmutable $time): array
    {
        $sections = array_keys($this->dishes);
        $mains = array_values(array_diff($sections, ['Petit déjeuner', 'Boissons', 'Accompagnements', 'À partager']));
        $guests = $this->pick([1 => 30, 2 => 38, 3 => 18, 4 => 14]);
        $chosen = [];

        for ($guest = 0; $guest < $guests; $guest++) {
            $section = $time->hour < 11 && isset($this->dishes['Petit déjeuner']) ? 'Petit déjeuner' : $mains[array_rand($mains)];
            $chosen[] = $this->dish($section);

            foreach (['Boissons' => 65, 'Accompagnements' => 25, 'À partager' => 10] as $extra => $chance) {
                if (isset($this->dishes[$extra]) && mt_rand(1, 100) <= $chance) {
                    $chosen[] = $this->dish($extra);
                }
            }
        }

        $items = [];
        $total = 0;

        foreach (array_count_values(array_column($chosen, 'id')) as $dishId => $quantity) {
            $dish = $chosen[array_search($dishId, array_column($chosen, 'id'), true)];
            $subtotal = $dish['price'] * $quantity;
            $total += $subtotal;
            $items[] = [
                'order_id' => $orderId, 'dish_id' => $dishId, 'dish_name' => $dish['name'], 'quantity' => $quantity,
                'unit_price' => $dish['price'], 'subtotal' => $subtotal, 'created_at' => $time, 'updated_at' => $time,
            ];
        }

        return [$items, $total];
    }

    private function dish(string $section): array
    {
        return $this->dishes[$section][$this->pick(array_column($this->dishes[$section], 'weight'))];
    }

    /** Orders of the last minutes, at every stage, so the screens of the team have something to show. */
    private function liveService(CarbonImmutable $now): void
    {
        $steps = count($this->waiters) > 1
            ? ['pending' => [1, 3, 6], 'preparing' => [9, 14, 18, 27], 'ready' => [21, 24], 'served' => [28, 29]]
            : ['pending' => [2], 'preparing' => [12]];

        foreach ($steps as $status => $ages) {
            foreach ($ages as $minutes) {
                $time = $now->subMinutes($minutes);
                $id = ++$this->orderId;
                [$items, $total] = $this->items($id, $time->setTime(13, 0));
                $type = $this->type();
                $this->rows['orders'][] = $type + [
                    'id' => $id, 'public_id' => (string) Str::uuid(), 'restaurant_id' => $this->restaurant->id,
                    'status' => $status, 'total_amount' => $total + $type['delivery_fee'],
                    'payment_method' => $this->pick(self::METHODS), 'payment_status' => 'pending', 'paid_at' => null,
                    'client_note' => $minutes === 3 ? 'Sans oignon pour l\'enfant' : null,
                    'ready_at' => in_array($status, ['ready', 'served'], true) ? $now->subMinutes(3) : null,
                    'served_at' => $status === 'served' ? $now->subMinute() : null,
                    'cancelled_at' => null, 'cancel_reason' => null, 'created_at' => $time, 'updated_at' => $time,
                ];
                array_push($this->rows['order_items'], ...$items);
            }
        }

        $this->flush();

        if (count($this->waiters) > 1) {
            $this->restaurant->tables()->where('number', '12')->update(['waiter_called_at' => $now->subMinutes(2)]);
        }

        foreach ($this->restaurant->orders()->where('status', 'cancelled')->latest('cancelled_at')->take(15)->get()->reverse() as $order) {
            (new ActivityLog)->forceFill([
                'restaurant_id' => $this->restaurant->id,
                'user_id' => $this->cashiers[0]->id,
                'user_name' => $this->cashiers[0]->name,
                'action' => 'order.cancelled',
                'description' => "Commande #{$order->id} annulée : {$order->cancel_reason}",
                'created_at' => $order->cancelled_at,
            ])->save();
        }
    }

    private function flush(): void
    {
        DB::transaction(function () {
            foreach ($this->rows as $table => $rows) {
                foreach (array_chunk($rows, 400) as $chunk) {
                    DB::table($table)->insert($chunk);
                }

                $this->rows[$table] = [];
            }
        });
    }

    /** Draws a key, the higher its weight the more often. */
    private function pick(array $weights): int|string
    {
        $draw = mt_rand(1, array_sum($weights));

        foreach ($weights as $key => $weight) {
            if (($draw -= $weight) <= 0) {
                return $key;
            }
        }

        return array_key_first($weights);
    }
}
