<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesRestaurant;
use Tests\TestCase;

class ClientOrderTest extends TestCase
{
    use CreatesRestaurant, RefreshDatabase;

    public function test_order_total_is_computed_from_database_prices(): void
    {
        $restaurant = $this->createRestaurant();

        $this->postOrder($restaurant, quantity: 2)->assertOk()->assertJson(['success' => true, 'total' => 6000]);

        $this->assertDatabaseHas('order_items', ['dish_name' => 'Garba', 'quantity' => 2, 'subtotal' => 6000]);
        $this->assertDatabaseHas('orders', ['table_number' => '1', 'total_amount' => 6000]);
    }

    public function test_dish_from_another_restaurant_is_refused(): void
    {
        $other = $this->createRestaurant();

        $this->postOrder($this->createRestaurant(), $this->dishOf($other))->assertUnprocessable();
        $this->assertSame(0, Order::count());
    }

    public function test_unavailable_dish_and_inactive_menu_are_refused(): void
    {
        $restaurant = $this->createRestaurant();
        $dish = $this->dishOf($restaurant);

        $dish->update(['is_available' => false]);
        $this->postOrder($restaurant, $dish)->assertUnprocessable();

        $dish->update(['is_available' => true]);
        $restaurant->menus()->update(['is_active' => false]);
        $this->postOrder($restaurant, $dish)->assertUnprocessable();
    }

    public function test_suspended_or_expired_restaurant_cannot_receive_orders(): void
    {
        $this->postOrder($this->createRestaurant(['is_active' => false]))->assertNotFound();
        $this->postOrder($this->createRestaurant(['subscription_expires_at' => now()->subDay()]))->assertForbidden();
        $this->assertSame(0, Order::count());
    }

    public function test_inactive_table_cannot_order(): void
    {
        $restaurant = $this->createRestaurant();
        $restaurant->tables()->update(['is_active' => false]);

        $this->postOrder($restaurant)->assertNotFound();
    }

    public function test_order_status_needs_the_public_identifier(): void
    {
        $order = $this->createOrder($this->createRestaurant());

        $this->getJson("/menu/order/{$order->id}/status")->assertNotFound();
        $this->getJson("/menu/order/{$order->public_id}/status")->assertOk()->assertJson(['status' => 'pending']);
    }

    public function test_orders_are_rate_limited_per_table(): void
    {
        $restaurant = $this->createRestaurant();

        foreach (range(1, 6) as $ignored) {
            $this->postOrder($restaurant)->assertOk();
        }

        $this->postOrder($restaurant)->assertTooManyRequests();
    }

    public function test_waiter_call_reaches_the_manager_and_can_be_closed(): void
    {
        $restaurant = $this->createRestaurant();
        $this->postJson("/menu/{$restaurant->slug}/table/1/call")->assertOk();

        $this->actingAs($restaurant->user);
        $this->get('/dashboard/orders')->assertSee('La table 1 appelle un serveur');
        $this->patch('/dashboard/tables/'.$restaurant->tables()->first()->id.'/answer-call')->assertRedirect();
        $this->get('/dashboard/orders')->assertDontSee('appelle un serveur');
    }

    public function test_dish_name_cannot_inject_script_in_the_menu(): void
    {
        $restaurant = $this->createRestaurant();
        $this->dishOf($restaurant)->update(['name' => "<img src=x onerror=alert(1)>');alert(2);('"]);

        $this->get("/menu/{$restaurant->slug}/table/1")
            ->assertOk()
            ->assertDontSee('<img src=x', false)
            ->assertDontSee("');alert(2)", false)
            ->assertSee('escapeHtml(item.name)', false);
    }
}
