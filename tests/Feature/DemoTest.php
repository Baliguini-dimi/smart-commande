<?php

namespace Tests\Feature;

use App\Models\CashSession;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesRestaurant;
use Tests\TestCase;

class DemoTest extends TestCase
{
    use CreatesRestaurant, RefreshDatabase;

    public function test_visitors_can_play_a_service_but_change_nothing_else(): void
    {
        config(['app.demo' => true]);
        $restaurant = $this->createRestaurant();
        $owner = $restaurant->user;
        $order = $this->createOrder($restaurant);

        $this->actingAs($owner)->patch(route('gerant.orders.pay', $order), ['method' => 'cash'])->assertSessionHasNoErrors();
        $this->assertTrue($order->refresh()->isPaid());

        $this->put('/password', ['current_password' => 'password', 'password' => 'Autre-Secret-99', 'password_confirmation' => 'Autre-Secret-99'])->assertSessionHasErrors('demo');
        $this->patch('/profile', ['name' => 'Pirate', 'email' => 'pirate@example.test', 'current_password' => 'password'])->assertSessionHasErrors('demo');
        $this->put(route('gerant.restaurant.update'), ['name' => 'Pirate'])->assertSessionHasErrors('demo');
        $this->post(route('gerant.team.store'), [])->assertSessionHasErrors('demo');
        $this->delete(route('gerant.dishes.destroy', $this->dishOf($restaurant)))->assertSessionHasErrors('demo');
        $this->post(route('two-factor.confirm'), ['code' => '000000'])->assertSessionHasErrors('demo');
        $this->assertNotSame('Pirate', $restaurant->refresh()->name);
    }

    public function test_no_account_can_be_opened_or_recovered_in_the_demo(): void
    {
        config(['app.demo' => true]);

        $this->get('/register')->assertRedirect('/login');
        $this->post('/register', ['name' => 'X'])->assertRedirect('/login');
        $this->post('/forgot-password', ['email' => 'x@example.test'])->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('proprietaire@example.test');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_the_ordinary_application_shows_no_demo_account(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('example.test')->assertSee('Ouvrir un compte');
        $this->artisan('demo:refresh')->assertFailed();
    }

    public function test_demo_dates_follow_the_calendar(): void
    {
        config(['app.demo' => true]);
        $this->travelTo('2026-12-01 09:00:00');
        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseMissing('users', ['email' => 'admin@example.test']);
        $this->assertFalse(User::whereIn('role', ['super_admin', 'support'])->exists());
        $before = Order::where('created_at', '<', '2026-12-01')->sum('total_amount');

        $this->travelTo('2027-02-10 12:15:00');
        $this->artisan('demo:refresh')->assertSuccessful();

        $this->assertSame('2027-02-10 12:14:00', Order::max('created_at'));
        $this->assertSame(0, Order::where('created_at', '>', now())->orWhere('updated_at', '>', now())->count());
        $this->assertSame('2027-02-09', substr((string) CashSession::whereNotNull('closed_at')->max('closed_at'), 0, 10));
        $this->assertEquals($before, Order::where('created_at', '<', '2027-02-10')->sum('total_amount'));
        $this->assertSame(0, DB::table('order_items')->whereNotIn('order_id', Order::select('id'))->count());
        $this->assertTrue(Order::where('status', 'pending')->where('created_at', '>', now()->subMinutes(10))->exists());
        $this->get('/r/la-cour-des-braises')->assertOk();
        $this->post('/login', ['email' => 'proprietaire@example.test', 'password' => 'password'])->assertRedirect();
        $this->get('/dashboard')->assertOk();
    }
}
