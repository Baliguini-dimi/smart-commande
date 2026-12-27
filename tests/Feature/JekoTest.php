<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\JekoService;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesRestaurant;
use Tests\Concerns\FakesJeko;
use Tests\TestCase;

class JekoTest extends TestCase
{
    use CreatesRestaurant, FakesJeko, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->useJeko();
    }

    /** @return array{Plan, Plan, Plan} */
    private function plans(): array
    {
        return array_map(
            fn (array $plan) => Plan::create(['name' => $plan[0], 'price_monthly' => $plan[1], 'max_tables' => 10, 'max_menus' => 2]),
            [['Petit', 5000], ['Moyen', 15000], ['Grand', 35000]],
        );
    }

    private function pay(Restaurant $restaurant, Plan $plan, int $months = 1): Restaurant
    {
        $subscriptions = app(SubscriptionService::class);
        $subscriptions->activate($subscriptions->createPending($restaurant, $plan, $months));

        return $restaurant->refresh();
    }

    public function test_webhook_signature_is_checked(): void
    {
        $order = $this->createOrder($this->createRestaurant(), 'wave');
        $payment = $this->onlinePayment($order, 'SIGNED');
        Http::fake(['*' => Http::response($this->jekoAnswer('SIGNED', 'success'))]);

        foreach (['', 'x', hash_hmac('sha256', 'other body', 'secret-fake')] as $signature) {
            $this->jekoWebhook('SIGNED', signature: $signature)->assertUnauthorized();
        }
        config(['services.jeko.webhook_secret' => null]);
        $this->jekoWebhook('SIGNED')->assertUnauthorized();
        Http::assertNothingSent();

        config(['services.jeko.webhook_secret' => 'secret-fake']);
        $this->jekoWebhook('SIGNED')->assertOk();
        $this->assertSame('success', $payment->refresh()->status);
    }

    public function test_other_notifications_are_ignored(): void
    {
        $this->onlinePayment($this->createOrder($this->createRestaurant(), 'wave'), 'KNOWN');

        $this->jekoWebhook('KNOWN', 'transfer')->assertOk();
        foreach (['unknown', ['x'], null] as $reference) {
            $this->jekoWebhook($reference)->assertOk();
        }
        Http::assertNothingSent();
    }

    public function test_an_incomplete_answer_or_another_payment_is_not_used(): void
    {
        $withoutAmount = ['reference' => 'MINE', 'status' => 'success'];
        Http::fakeSequence()->push($this->jekoAnswer('OTHER', 'success'))->push($withoutAmount)->push(['status' => ['x'], 'reference' => 'MINE']);

        for ($i = 0; $i < 3; $i++) {
            $this->assertNull(app(JekoService::class)->verifyPayment('id', 'MINE'));
        }
    }

    public function test_orders_are_paid_on_site_only(): void
    {
        $order = $this->createOrder($this->createRestaurant(), 'wave');

        $this->get("/commande/{$order->public_id}")->assertDontSee('Jèko')->assertSee('Vous réglez à la caisse');
        $this->postJson("/menu/payment/{$order->public_id}/initiate")->assertStatus(503);
        $this->assertDatabaseCount('payments', 0);
        Http::assertNothingSent();
    }

    public function test_subscription_request_sent_to_jeko(): void
    {
        [$plan] = $this->plans();
        $this->actingAs($this->createRestaurant()->user);
        Http::fakeSequence()->push($this->jekoPage(), 201)
            ->push(['id' => 'payment_method_disabled', 'message' => 'off'], 400)
            ->push(['redirectUrl' => 'http://pay.test/x', 'id' => 'r'])
            ->pushFailedConnection();
        $send = fn () => $this->postJson("/dashboard/subscription/{$plan->id}", ['months' => 1, 'method' => 'orange_money']);

        $send()->assertOk()->assertExactJson(['success' => true, 'payment_url' => 'https://pay.test/x']);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.jeko.africa/partner_api/payment_requests'
            && $request->hasHeader('X-API-KEY', 'key-fake')
            && $request->hasHeader('X-API-KEY-ID', 'id-fake')
            && $request['storeId'] === 'store-fake'
            && $request['amountCents'] === 500000
            && $request['currency'] === 'XOF'
            && $request['paymentDetails']['type'] === 'redirect'
            && $request['paymentDetails']['data']['paymentMethod'] === 'orange');
        $this->assertDatabaseHas('payments', ['status' => 'pending', 'method' => 'orange_money', 'provider_ref' => 'request-1']);

        $send()->assertStatus(503)->assertJsonFragment(['message' => 'Orange Money est indisponible pour le moment. Choisissez un autre moyen de paiement.']);
        $send()->assertStatus(503);
        $send()->assertStatus(503);
        $this->assertDatabaseHas('payments', ['status' => 'failed', 'provider_ref' => null]);

        config(['services.jeko.store_id' => null]);
        $send()->assertStatus(503);
    }

    public function test_a_payment_being_confirmed_is_announced(): void
    {
        [$plan] = $this->plans();
        $restaurant = $this->createRestaurant();
        Http::fake(['*/payment_requests' => Http::response($this->jekoPage()), '*' => Http::response([], 500)]);
        $this->actingAs($restaurant->user)->postJson("/dashboard/subscription/{$plan->id}", ['months' => 1, 'method' => 'wave'])->assertOk();

        $this->get('/dashboard/subscription')->assertSee('attend sa confirmation');
        $this->travel(16)->minutes();
        $this->get('/dashboard/subscription')->assertDontSee('attend sa confirmation');
    }

    public function test_command_settles_a_payment_whose_notification_was_lost(): void
    {
        $order = $this->createOrder($this->createRestaurant(), 'wave');
        $this->onlinePayment($order, 'LOST')->forceFill(['status' => 'failed', 'created_at' => now()->subHours(5)])->save();
        Http::fake(['*/payment_requests/id-LOST' => Http::response($this->jekoAnswer('LOST', 'success'))]);

        $this->artisan('payments:check')->assertSuccessful();
        Http::assertNothingSent();

        $this->artisan('payments:check --hours=72')->assertSuccessful();
        $this->assertTrue(Order::find($order->id)->isPaid());
    }

    public function test_a_year_costs_ten_months_and_opens_twelve(): void
    {
        $this->freezeSecond();
        [, $plan] = $this->plans();
        $restaurant = $this->createRestaurant(['subscription_expires_at' => null]);
        Http::fake([
            '*/payment_requests' => Http::response($this->jekoPage()),
            '*/payment_requests/request-1' => fn () => Http::response($this->jekoAnswer(Payment::sole()->transaction_id, 'success', 150000)),
        ]);
        $this->actingAs($restaurant->user);

        foreach ([null, 2, 13, 'x'] as $months) {
            $this->postJson("/dashboard/subscription/{$plan->id}", ['months' => $months, 'method' => 'wave'])->assertUnprocessable();
        }
        $this->postJson("/dashboard/subscription/{$plan->id}", ['months' => 12, 'method' => 'cash'])->assertUnprocessable();
        $this->postJson("/dashboard/subscription/{$plan->id}", ['months' => 12, 'method' => 'moov_money'])->assertOk();
        Http::assertSent(fn ($request) => $request['amountCents'] === 15000000);

        $this->get('/dashboard/subscription')->assertOk();
        $this->assertTrue($restaurant->refresh()->subscription_expires_at->equalTo(now()->addMonthsNoOverflow(12)));
    }

    public function test_a_new_restaurant_gets_one_free_trial(): void
    {
        $this->freezeSecond();
        [, $middle] = $this->plans();
        $owner = User::factory()->create()->refresh();

        $this->actingAs($owner)->put('/dashboard/restaurant', ['name' => 'Chez Awa'])->assertRedirect();
        $restaurant = $owner->refresh()->restaurant;

        $this->assertTrue($restaurant->isOnTrial());
        $this->assertSame($middle->id, $restaurant->plan_id);
        $this->assertTrue($restaurant->subscription_expires_at->equalTo(now()->addDays(30)));
        $this->get('/dashboard')->assertSee('Essai gratuit');

        $this->travel(31)->days();
        $this->put('/dashboard/restaurant', ['name' => 'Chez Awa 2', 'trial_ends_at' => '2099-01-01', 'subscription_expires_at' => '2099-01-01'])->assertRedirect();
        $this->assertFalse($restaurant->refresh()->hasActiveSubscription());
    }

    public function test_free_days_are_kept_but_never_multiplied(): void
    {
        $this->freezeSecond();
        [$small, , $large] = $this->plans();
        $restaurant = $this->createRestaurant();
        app(SubscriptionService::class)->startTrial($restaurant);
        $trialEnd = now()->addDays(30);

        $this->pay($restaurant, $large);
        $this->assertFalse($restaurant->isOnTrial());
        $paidEnd = $trialEnd->copy()->addMonthNoOverflow();
        $this->assertTrue($restaurant->subscription_expires_at->equalTo($paidEnd));

        // Only the paid month is worth seven months of the small plan.
        $this->pay($restaurant, $small);
        $expected = $trialEnd->copy()->addSeconds((int) ($trialEnd->diffInSeconds($paidEnd) * 7))->addMonthNoOverflow();
        $this->assertTrue($restaurant->subscription_expires_at->equalTo($expected));
    }
}
