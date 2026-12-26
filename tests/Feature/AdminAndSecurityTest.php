<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\CashSession;
use App\Models\Dish;
use App\Models\Order;
use App\Models\Plan;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesRestaurant;
use Tests\TestCase;

class AdminAndSecurityTest extends TestCase
{
    use CreatesRestaurant, RefreshDatabase;

    public function test_admin_pages_open_and_are_closed_to_managers(): void
    {
        $restaurant = $this->createRestaurant();

        $this->actingAs($restaurant->user)->get('/admin')->assertForbidden();

        $this->actingAs($this->createAdmin());
        $this->get('/home')->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
        $this->get('/admin/restaurants')->assertOk()->assertSee('Maquis Test');
    }

    public function test_admin_records_a_subscription_paid_directly(): void
    {
        $this->freezeSecond();
        $plan = Plan::create(['name' => 'Starter', 'price_monthly' => 5000, 'max_tables' => 5, 'max_menus' => 1]);
        $restaurant = $this->createRestaurant(['subscription_expires_at' => null]);

        $this->actingAs($this->createAdmin())->post("/admin/restaurants/{$restaurant->id}/subscription", [
            'plan_id' => $plan->id, 'months' => '3', 'payment_ref' => 'WAVE-123',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($restaurant->refresh()->subscription_expires_at->equalTo(now()->addMonthsNoOverflow(3)));
        $this->assertDatabaseHas('subscriptions', ['amount_paid' => 15000, 'payment_ref' => 'WAVE-123', 'status' => 'active']);
    }

    public function test_role_cannot_be_chosen_at_registration(): void
    {
        $this->post('/register', [
            'name' => 'X', 'email' => 'x@example.test', 'role' => 'super_admin',
            'password' => 'password-for-test', 'password_confirmation' => 'password-for-test',
        ])->assertRedirect('/home');

        $this->assertSame(Role::Owner, User::sole()->role);
    }

    public function test_create_admin_command(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Name', 'Admin')
            ->expectsQuestion('Email', 'admin@example.test')
            ->expectsQuestion('Password (12 characters minimum)', 'long-test-password')
            ->assertSuccessful();

        $this->assertTrue(User::sole()->role === Role::SuperAdmin);
    }

    public function test_security_headers_are_sent(): void
    {
        $response = $this->get('/login')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');

        $this->assertStringContainsString("object-src 'none'", $response->headers->get('Content-Security-Policy'));
    }

    public function test_demo_data_can_be_loaded(): void
    {
        $this->seed();

        $code = RestaurantTable::where('restaurant_id', 1)->where('number', '1')->value('access_code');
        $this->get("/menu/la-cour-des-braises/table/1/$code")->assertOk()->assertSee('Poulet braisé');
        $this->assertDatabaseCount('restaurants', 5);
        $this->assertSame(60, Dish::whereHas('category.menu', fn ($menu) => $menu->where('restaurant_id', 1))->count());

        // The books are right: totals match the lines, tills match the payments.
        $this->assertGreaterThan(20, Order::count());
        Order::with('orderItems')->each(fn (Order $order) => $this->assertSame(
            (int) $order->total_amount, $order->orderItems->sum('subtotal') + (int) $order->delivery_fee
        ));
        CashSession::whereNotNull('closed_at')->each(fn (CashSession $session) => $this->assertSame(
            $session->expected_amount, $session->currentAmount()
        ));
    }
}
