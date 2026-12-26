<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\Plan;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Database\Seeder;

/**
 * Demo data for local development only. Plan names and prices are examples.
 */
class DatabaseSeeder extends Seeder
{
    public function run(OrderService $orders, PaymentService $payments): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Demo data must not be loaded in production.');

            return;
        }

        $starter = Plan::create(['name' => 'Starter', 'price_monthly' => 5000, 'max_tables' => 10, 'max_menus' => 1]);
        Plan::create(['name' => 'Pro', 'price_monthly' => 15000, 'max_tables' => 30, 'max_menus' => 3]);

        $admin = User::factory()->make(['name' => 'Admin Demo', 'email' => 'admin@example.test']);
        $admin->role = Role::SuperAdmin;
        $admin->save();

        $restaurant = Restaurant::create([
            'user_id' => User::factory()->create(['name' => 'Gérant Démo', 'email' => 'gerant@example.test'])->id,
            'plan_id' => $starter->id,
            'name' => 'Maquis Démo',
            'slug' => 'maquis-demo',
            'address' => 'Yopougon, Abidjan',
            'subscription_expires_at' => now()->addMonth(),
        ]);

        $tables = collect(range(1, 6))->map(fn (int $number) => $restaurant->tables()->create([
            'number' => (string) $number,
            'zone' => $number < 4 ? 'Salle' : 'Terrasse',
        ]));

        $restaurant->cashSessions()->create(['opening_float' => 20000, 'opened_at' => now()]);
        $menu = $restaurant->menus()->create(['name' => 'Carte']);
        $dishes = collect([
            'Grillades' => ['Poulet braisé' => 4500, 'Carpe braisée' => 5000],
            'Sauces' => ['Foutou sauce graine' => 3000, 'Riz sauce arachide' => 2000],
            'Boissons' => ['Bissap' => 500, 'Gnamankoudji' => 500],
        ])->flatMap(function (array $items, string $name) use ($menu) {
            $category = $menu->categories()->create(['name' => $name]);

            return collect($items)->map(
                fn (int $price, string $dish) => $category->dishes()->create(['name' => $dish, 'price' => $price])
            )->values();
        });

        foreach (range(1, 40) as $index) {
            $order = $orders->place($restaurant, [
                'items' => $dishes->random(2)->map(fn ($dish) => ['dish_id' => $dish->id, 'quantity' => random_int(1, 3)])->values()->all(),
                'payment_method' => 'cash',
            ], $tables->random());

            if ($index > 5) {
                $payments->recordAtCounter($order, PaymentMethod::Cash, $restaurant->user);
                $order->refresh()->forceFill(['status' => 'served', 'created_at' => now()->subHours(random_int(1, 160))])->save();
            }
        }
    }
}
