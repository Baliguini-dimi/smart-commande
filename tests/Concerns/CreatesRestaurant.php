<?php

namespace Tests\Concerns;

use App\Enums\Role;
use App\Http\Middleware\EnsureTwoFactor;
use App\Models\Dish;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Testing\TestResponse;

trait CreatesRestaurant
{
    /** A restaurant ready to receive orders: table 1 and one dish at 3000 F. */
    protected function createRestaurant(array $attributes = []): Restaurant
    {
        $restaurant = Restaurant::create($attributes + [
            'user_id' => User::factory()->create()->refresh()->id,
            'name' => 'Maquis Test',
            'is_active' => true,
            'subscription_expires_at' => now()->addMonth(),
        ]);
        $restaurant->cashSessions()->create(['opening_float' => 0, 'opened_at' => now()]);
        $restaurant->tables()->create(['number' => '1', 'is_active' => true]);
        $restaurant->menus()->create(['name' => 'Carte', 'is_active' => true])
            ->categories()->create(['name' => 'Plats'])
            ->dishes()->create(['name' => 'Garba', 'price' => 3000, 'is_available' => true]);

        return $restaurant;
    }

    protected function createMember(Restaurant $restaurant, Role $role): User
    {
        $member = User::factory()->create()->forceFill(['role' => $role, 'restaurant_id' => $restaurant->id]);
        $member->save();

        return $member;
    }

    protected function dishOf(Restaurant $restaurant): Dish
    {
        return $restaurant->menus()->first()->categories()->first()->dishes()->first();
    }

    protected function postOrder(Restaurant $restaurant, ?Dish $dish = null, string $method = 'cash', int $quantity = 1): TestResponse
    {
        return $this->postJson("/menu/{$restaurant->slug}/table/1/order", [
            'items' => [['dish_id' => ($dish ?? $this->dishOf($restaurant))->id, 'quantity' => $quantity]],
            'payment_method' => $method,
        ]);
    }

    protected function createOrder(Restaurant $restaurant, string $method = 'cash'): Order
    {
        return Order::where('public_id', $this->postOrder($restaurant, method: $method)->json('order_id'))->firstOrFail();
    }

    protected function createAdmin(): User
    {
        $admin = User::factory()->make();
        $admin->role = Role::SuperAdmin;
        $admin->two_factor_confirmed_at = now();
        $admin->save();
        // Already past the second step in this session.
        $this->withSession([EnsureTwoFactor::SESSION => $admin->id]);

        return $admin;
    }
}
