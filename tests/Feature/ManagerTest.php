<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesRestaurant;
use Tests\TestCase;

class ManagerTest extends TestCase
{
    use CreatesRestaurant, RefreshDatabase;

    public function test_every_page_sends_a_new_manager_to_the_restaurant_form(): void
    {
        $this->actingAs(User::factory()->create()->refresh());

        foreach (['', '/orders', '/menus', '/tables', '/analytics', '/subscription'] as $page) {
            $this->get('/dashboard'.$page)->assertRedirect('/dashboard/restaurant/edit');
        }

        $this->get('/dashboard/restaurant/edit')->assertOk();
    }

    public function test_every_page_opens_for_a_manager_with_orders(): void
    {
        $restaurant = $this->createRestaurant();
        $this->createOrder($restaurant);
        $this->actingAs($restaurant->user);

        foreach (['', '/orders', '/orders?etat=pending', '/orders?etat=toutes', '/orders?q=1', '/orders/create', '/cuisine', '/cash', '/team', '/reservations', '/journal', '/menus', '/menus/'.$restaurant->menus()->first()->id, '/tables', '/analytics', '/analytics?jours=365', '/restaurant/edit', '/subscription'] as $page) {
            $this->get('/dashboard'.$page)->assertOk();
        }
    }

    public function test_deleting_menu_and_table_keeps_sales(): void
    {
        $restaurant = $this->createRestaurant();
        $order = $this->createOrder($restaurant);
        $this->actingAs($restaurant->user);

        $this->delete('/dashboard/menus/'.$restaurant->menus()->first()->id)->assertRedirect();
        $this->delete('/dashboard/tables/'.$restaurant->tables()->first()->id)->assertRedirect();

        $this->assertSame(1, Order::count());
        $this->assertSame('Garba', OrderItem::sole()->dish_name);
        $this->get('/dashboard/orders')->assertOk()->assertSee('Garba');
        $this->get("/menu/payment/{$order->public_id}/return")->assertRedirect("/commande/{$order->public_id}");
        $this->get("/commande/{$order->public_id}")->assertOk()->assertSee('Garba');
    }

    public function test_plan_limits_are_enforced(): void
    {
        Storage::fake('public');
        $plan = Plan::create(['name' => 'Starter', 'price_monthly' => 5000, 'max_tables' => 2, 'max_menus' => 1]);
        $restaurant = $this->createRestaurant(['plan_id' => $plan->id]);
        $this->actingAs($restaurant->user);

        $this->post('/dashboard/tables', ['number' => '2'])->assertSessionHasNoErrors();
        $this->post('/dashboard/tables', ['number' => '3'])->assertSessionHasErrors('number');
        $this->post('/dashboard/menus', ['name' => 'Soir'])->assertSessionHasErrors('name');

        $this->assertSame(2, $restaurant->tables()->count());
        $this->assertSame(1, $restaurant->menus()->count());
        Storage::disk('public')->assertExists($restaurant->tables()->where('number', '2')->value('qr_code_path'));
    }

    public function test_manager_cannot_touch_another_restaurant(): void
    {
        $other = $this->createRestaurant();
        $order = $this->createOrder($other);
        $table = $other->tables()->first();
        $this->actingAs($this->createRestaurant()->user);

        $this->get('/dashboard/menus/'.$other->menus()->first()->id)->assertForbidden();
        $this->delete('/dashboard/dishes/'.$this->dishOf($other)->id)->assertForbidden();
        $this->delete("/dashboard/tables/{$table->id}")->assertForbidden();
        $this->patch("/dashboard/tables/{$table->id}/answer-call")->assertForbidden();
        $this->patchJson("/dashboard/orders/{$order->id}/status", ['status' => 'served'])->assertForbidden();
    }

    public function test_account_with_sales_cannot_be_deleted(): void
    {
        $restaurant = $this->createRestaurant();
        $this->createOrder($restaurant);

        $this->actingAs($restaurant->user)
            ->delete('/profile', ['password' => 'password'])
            ->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertSame(1, Order::count());
    }
}
