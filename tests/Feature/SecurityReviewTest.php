<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Plan;
use App\Models\User;
use App\Services\QrCodeService;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesRestaurant;
use Tests\TestCase;

/** One test per weakness found by the security review of 26 December 2026. */
class SecurityReviewTest extends TestCase
{
    use CreatesRestaurant, RefreshDatabase;

    private function plan(int $price, int $tables = 100): Plan
    {
        return Plan::create(['name' => "Forfait $price", 'price_monthly' => $price, 'max_tables' => $tables, 'max_menus' => 5, 'is_active' => true]);
    }

    private function subscribe($restaurant, Plan $plan, int $months): void
    {
        $service = app(SubscriptionService::class);
        $service->activate($service->createPending($restaurant, $plan, $months), $months);
        $restaurant->refresh();
    }

    public function test_days_left_on_a_cheap_plan_are_converted_when_the_plan_changes(): void
    {
        $this->freezeSecond();
        $restaurant = $this->createRestaurant(['subscription_expires_at' => null]);
        $this->subscribe($restaurant, $this->plan(5000), 10);
        $left = now()->diffInDays($restaurant->subscription_expires_at);

        $this->subscribe($restaurant, $this->plan(50000), 1);

        $expected = now()->addSeconds((int) ($left * 86400 / 10))->addMonthNoOverflow();
        $this->assertEqualsWithDelta($expected->timestamp, $restaurant->subscription_expires_at->timestamp, 86400);
    }

    public function test_tables_beyond_the_plan_are_closed_and_stay_closed(): void
    {
        $restaurant = $this->createRestaurant();
        $restaurant->tables()->create(['number' => '2', 'is_active' => true]);
        $extra = $restaurant->tables()->create(['number' => '3', 'is_active' => true]);

        $this->subscribe($restaurant, $this->plan(5000, 2), 1);
        $this->assertFalse((bool) $extra->refresh()->is_active);

        $this->actingAs($restaurant->user)->patch(route('gerant.tables.update', $extra))->assertSessionHasErrors('number');
        $this->assertFalse((bool) $extra->refresh()->is_active);
    }

    public function test_a_new_code_closes_the_old_address_of_the_table(): void
    {
        Storage::fake('public');
        $restaurant = $this->createRestaurant();
        $table = $restaurant->tables()->first();
        // Codes printed before this version have no secret part and keep working.
        $this->get("/menu/{$restaurant->slug}/table/1")->assertOk();

        app(QrCodeService::class)->storeForTable($table, $restaurant);
        $first = $table->refresh()->access_code;
        $this->get("/menu/{$restaurant->slug}/table/1/$first")->assertOk();
        $this->get("/menu/{$restaurant->slug}/table/1")->assertNotFound();
        $this->postOrder($restaurant)->assertNotFound();
        $this->postJson("/menu/{$restaurant->slug}/table/1/call")->assertNotFound();
        $this->postJson("/menu/{$restaurant->slug}/table/1/call/$first")->assertOk();

        app(QrCodeService::class)->storeForTable($table, $restaurant);
        $this->get("/menu/{$restaurant->slug}/table/1/$first")->assertNotFound();
    }

    public function test_a_cancelled_order_cannot_be_paid_online(): void
    {
        Http::preventStrayRequests();
        config(['services.cinetpay.api_key' => 'test-key', 'services.cinetpay.site_id' => 'test-site']);
        $order = $this->createOrder($this->createRestaurant(), 'wave');
        $order->update(['status' => 'cancelled']);

        $this->postJson("/menu/payment/{$order->public_id}/initiate")->assertStatus(409);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_an_online_payment_after_the_till_is_reported_to_the_manager(): void
    {
        Http::fake(['*/payment/check' => Http::response(['code' => '00', 'data' => ['status' => 'ACCEPTED', 'amount' => '3000', 'currency' => 'XOF']])]);
        config(['services.cinetpay.api_key' => 'test-key', 'services.cinetpay.site_id' => 'test-site']);
        $restaurant = $this->createRestaurant();
        $order = $this->createOrder($restaurant, 'wave');
        $order->payments()->create(['amount' => 3000, 'method' => 'wave', 'status' => 'pending', 'transaction_id' => 'AGLATE']);
        $order->update(['payment_status' => 'paid', 'paid_at' => now()]);

        $this->post('/menu/payment/notify', ['cpm_trans_id' => 'AGLATE'])->assertOk();

        $this->assertDatabaseHas('activity_logs', ['action' => 'payment.refund_due', 'restaurant_id' => $restaurant->id]);
    }

    public function test_a_manager_cannot_lift_a_block_set_by_the_platform(): void
    {
        $restaurant = $this->createRestaurant();
        $member = $this->createMember($restaurant, Role::Cashier);
        $member->forceFill(['is_active' => false, 'platform_blocked_at' => now()])->save();

        $this->actingAs($restaurant->user)->patch(route('gerant.team.update', $member), ['is_active' => 1])->assertForbidden();
        $this->assertFalse($member->refresh()->is_active);
    }

    public function test_a_blocked_account_loses_every_page_at_once(): void
    {
        $member = $this->createMember($this->createRestaurant(), Role::Waiter);
        $this->actingAs($member)->get('/profile')->assertOk();
        $member->forceFill(['is_active' => false])->save();

        $this->get('/profile')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_changing_the_address_needs_the_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', ['name' => 'X', 'email' => 'voleur@example.test'])->assertSessionHasErrors('current_password');
        $this->assertNotSame('voleur@example.test', $user->refresh()->email);
    }

    public function test_a_new_password_closes_the_other_devices(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/profile')->assertOk();
        $token = $user->refresh()->remember_token;

        // Changed from somewhere else, while this session stays open.
        $user->forceFill(['password' => 'un-autre-mot-de-passe'])->save();
        $this->app['auth']->forgetGuards();
        $this->get('/profile')->assertRedirect('/login');

        $this->actingAs($user->refresh())->put('/password', [
            'current_password' => 'un-autre-mot-de-passe', 'password' => 'Encore-Un-Autre-9', 'password_confirmation' => 'Encore-Un-Autre-9',
        ])->assertSessionHasNoErrors();
        $this->assertNotSame($token, $user->refresh()->remember_token);
    }

    public function test_one_address_cannot_try_many_accounts(): void
    {
        foreach (range(1, 40) as $i) {
            $this->post('/login', ['email' => "personne$i@example.test", 'password' => 'essai']);
        }
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_the_forgotten_password_page_does_not_tell_who_has_an_account(): void
    {
        $known = $this->post('/forgot-password', ['email' => User::factory()->create()->email]);
        $message = session('status');
        $known->assertSessionHasNoErrors();

        $this->post('/forgot-password', ['email' => 'inconnu@example.test'])->assertSessionHasNoErrors()->assertSessionHas('status', $message);
    }

    public function test_a_member_cannot_erase_their_name_from_the_till(): void
    {
        $cashier = $this->createMember($this->createRestaurant(), Role::Cashier);

        $this->actingAs($cashier)->delete('/profile', ['password' => 'password'])->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->assertNotNull($cashier->fresh());
    }
}
