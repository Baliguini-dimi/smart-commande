<?php

namespace App\Console\Commands;

use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * The demo database is built once, with the image, and ends with a full day of sales.
 * At each start, that day becomes today: later sales are removed, orders in progress happen now.
 */
class RefreshDemo extends Command
{
    protected $signature = 'demo:refresh';

    protected $description = 'Move the dates of the demo data to the present (SQLite demo only)';

    private const DATES = [
        'orders' => ['created_at', 'updated_at', 'paid_at', 'ready_at', 'served_at', 'cancelled_at'],
        'order_items' => ['created_at', 'updated_at'],
        'payments' => ['created_at', 'updated_at'],
        'cash_sessions' => ['opened_at', 'closed_at', 'created_at', 'updated_at'],
        'activity_logs' => ['created_at'],
        'restaurants' => ['subscription_expires_at', 'trial_ends_at'],
        'subscriptions' => ['starts_at', 'expires_at', 'created_at', 'updated_at'],
        'reservations' => ['reserved_at'],
    ];

    public function handle(): int
    {
        if (! config('app.demo') || DB::getDriverName() !== 'sqlite') {
            $this->error('Only for the demo.');

            return self::FAILURE;
        }

        $last = Order::max('created_at');

        if (! $last) {
            return self::SUCCESS;
        }

        $last = CarbonImmutable::parse($last);
        $days = (int) $last->startOfDay()->diffInDays(now()->startOfDay());

        DB::transaction(function () use ($last, $days) {
            foreach ($days ? self::DATES : [] as $table => $columns) {
                $this->move($table, $columns, "$days days");
            }

            // Served but not paid counts as in progress: the customer is still at the table.
            $live = "paid_at is null and status <> 'cancelled'";
            $seconds = (int) $last->addDays($days)->diffInSeconds(now()->subMinute()).' seconds';
            $this->move('order_items', self::DATES['order_items'], $seconds, "order_id in (select id from orders where $live)");
            $this->move('orders', self::DATES['orders'], $seconds, $live);
            DB::table('restaurant_tables')->whereNotNull('waiter_called_at')->update(['waiter_called_at' => now()->subMinutes(2)]);

            $later = DB::table('orders')->where('updated_at', '>', now())->pluck('id');

            foreach ($later->chunk(500) as $ids) {
                DB::table('payments')->whereIn('order_id', $ids)->delete();
                DB::table('order_items')->whereIn('order_id', $ids)->delete();
                DB::table('orders')->whereIn('id', $ids)->delete();
            }

            DB::table('activity_logs')->where('created_at', '>', now())->delete();
            DB::table('cash_sessions')->where('opened_at', '>', now())->update(['opened_at' => now()->subHour()]);
        });

        $this->info("Demo moved by $days day(s).");

        return self::SUCCESS;
    }

    private function move(string $table, array $columns, string $step, string $where = '1 = 1'): void
    {
        $set = implode(', ', array_map(fn ($column) => "$column = datetime($column, ?)", $columns));
        DB::update("update $table set $set where $where", array_fill(0, count($columns), $step));
    }
}
