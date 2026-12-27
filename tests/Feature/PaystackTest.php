<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Plan;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\PaystackService;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesRestaurant;
use Tests\Concerns\FakesPaystack;
use Tests\TestCase;

class PaystackTest extends TestCase
{
    use CreatesRestaurant, FakesPaystack, RefreshDatabase;

    private const BODY = '{"event":"charge.success","data":{"reference":"unknown"}}';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->usePaystack();
    }

    private function sign(int $time, string $secret = 'whsec_fake'): string
    {
        return 'whk_1:'.hash_hmac('sha512', $time.'.'.self::BODY, $secret);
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
        $this->freezeSecond();
        $now = now()->getTimestamp();
        $send = fn (string $signature) => $this->sendWebhook(self::BODY, ['HTTP_PAYSTACK_SIGNATURE' => $signature]);

        $send("t=$now,v1={$this->sign($now)}")->assertOk();
        // While a secret is being replaced, one valid signature is enough.
        $send("t=$now,v1={$this->sign($now, 'old')},v1={$this->sign($now)}")->assertOk();

        $old = $now - 301;
        foreach ([
            '', 'x', "t=$now", "v1={$this->sign($now)}", "t=$now,v1={$this->sign($now, 'wrong')}",
            "t=$old,v1={$this->sign($old)}", "t=$now,t=$now,v1={$this->sign($now)}", "t=$now,v1=whk_1:",
        ] as $signature) {
            $send($signature)->assertUnauthorized();
        }

        // The older header must not be a way around the signing secret.
        $this->sendWebhook(self::BODY, ['HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', self::BODY, 'sk_test_fake')])->assertUnauthorized();
    }

    public function test_older_signature_works_only_without_a_signing_secret(): void
    {
        config(['services.paystack.webhook_secret' => null]);

        $this->sendWebhook(self::BODY, ['HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', self::BODY, 'sk_test_fake')])->assertOk();
        $this->sendWebhook(self::BODY, ['HTTP_X_PAYSTACK_SIGNATURE' => 'wrong'])->assertUnauthorized();
        config(['services.paystack.secret_key' => null]);
        $this->sendWebhook(self::BODY, ['HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', self::BODY, '')])->assertUnauthorized();
    }

    public function test_other_events_are_ignored(): void
    {
        $this->paystackWebhook('X', 'transfer.success')->assertOk();
        $this->paystackWebhook(['x'])->assertOk();
        $this->paystackWebhook(null)->assertOk();
        Http::assertNothingSent();
    }

    public function test_an_answer_about_another_payment_is_not_used(): void
    {
        Http::fake(['*' => Http::response($this->paystackAnswer('OTHER', 'success'))]);

        $this->assertNull(app(PaystackService::class)->verifyPayment('MINE'));
    }

    public function test_a_test_key_is_refused_in_production(): void
    {
        $this->app['env'] = 'production';
        $this->assertFalse(app(PaystackService::class)->isConfigured());

        config(['services.paystack.secret_key' => 'sk_live_fake']);
        $this->assertTrue(app(PaystackService::class)->isConfigured());
    }

    public function test_customer_pays_on_site_without_an_account_for_the_restaurant(): void
    {
        $online = $this->createOrder($this->createOnlineRestaurant(), 'wave');
        $this->get("/commande/{$online->public_id}")->assertSee('Paystack');

        $moov = $this->createOrder($this->createOnlineRestaurant('ACCT_test2'), 'moov_money');
        $none = $this->createOrder($this->createRestaurant(), 'wave');

        foreach ([$moov, $none] as $order) {
            $this->get("/commande/{$order->public_id}")->assertDontSee('Paystack')->assertSee('Vous réglez à la caisse');
            $this->postJson("/menu/payment/{$order->public_id}/initiate")->assertStatus(503);
        }
        $this->assertDatabaseCount('payments', 0);
        Http::assertNothingSent();
    }

    public function test_command_settles_a_payment_whose_notification_was_lost(): void
    {
        $order = $this->createOrder($this->createOnlineRestaurant(), 'wave');
        $lost = $order->payments()->create(['amount' => 3000, 'method' => 'wave', 'status' => 'failed', 'transaction_id' => 'LOST']);
        $lost->forceFill(['created_at' => now()->subHours(5)])->save();
        Http::fake(['*/transaction/verify/LOST' => Http::response($this->paystackAnswer('LOST', 'success'))]);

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
            '*/transaction/initialize' => Http::response($this->paystackPage()),
            '*/transaction/verify/*' => fn ($request) => Http::response($this->paystackAnswer(basename($request->url()), 'success', 150000)),
        ]);
        $this->actingAs($restaurant->user);

        foreach ([null, 0, 2, 13, 'x'] as $months) {
            $this->postJson("/dashboard/subscription/{$plan->id}", ['months' => $months])->assertUnprocessable();
        }
        $this->postJson("/dashboard/subscription/{$plan->id}", ['months' => 12])->assertOk();
        Http::assertSent(fn ($request) => $request['amount'] === 15000000
            && $request['email'] === $restaurant->user->email
            && ! isset($request['subaccount']));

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

    public function test_administrator_opens_and_closes_online_payment(): void
    {
        $restaurant = $this->createRestaurant();
        $url = "/admin/restaurants/{$restaurant->id}/payment-account";
        Http::fake(['*/subaccount/ACCT_new' => Http::response($this->account())]);

        $this->actingAs($restaurant->user)->put($url, ['paystack_subaccount' => 'ACCT_new'])->assertForbidden();

        $this->actingAs($this->createAdmin());
        $this->put($url, ['paystack_subaccount' => 'ACCT_new'])->assertSessionHasNoErrors();
        $this->assertSame('ACCT_new', $restaurant->refresh()->paystack_subaccount);
        $this->get('/admin/restaurants')->assertOk()->assertSee('ACCT_new');

        $other = $this->createRestaurant();
        $this->put("/admin/restaurants/{$other->id}/payment-account", ['paystack_subaccount' => 'ACCT_new'])->assertSessionHasErrors('paystack_subaccount');

        $this->put($url, ['paystack_subaccount' => 'mauvais'])->assertSessionHasErrors(['paystack_subaccount' => 'Le code du sous-compte commence par ACCT_, suivi de lettres et de chiffres.']);
        $this->put($url, ['paystack_subaccount' => ''])->assertSessionHasNoErrors();
        $this->assertNull($restaurant->refresh()->paystack_subaccount);
    }

    #[DataProvider('refusedAccounts')]
    public function test_unsuitable_accounts_are_refused(string $code, array $changes, int $status = 200): void
    {
        $restaurant = $this->createRestaurant();
        Http::fake(['*' => Http::response($this->account($changes), $status)]);

        $this->actingAs($this->createAdmin())
            ->put("/admin/restaurants/{$restaurant->id}/payment-account", ['paystack_subaccount' => $code])
            ->assertSessionHasErrors('paystack_subaccount');
        $this->assertNull($restaurant->refresh()->paystack_subaccount);
    }

    public static function refusedAccounts(): array
    {
        return [
            'bad format' => ['../transaction', []],
            'not found' => ['ACCT_new', [], 404],
            'other account' => ['ACCT_new', ['subaccount_code' => 'ACCT_other']],
            'closed' => ['ACCT_new', ['active' => false]],
            'other currency' => ['ACCT_new', ['currency' => 'NGN']],
            'platform keeps a share' => ['ACCT_new', ['percentage_charge' => 5]],
        ];
    }

    private function account(array $changes = []): array
    {
        return ['status' => true, 'data' => $changes + [
            'subaccount_code' => 'ACCT_new', 'business_name' => 'Chez Awa', 'active' => true, 'currency' => 'XOF', 'percentage_charge' => 0,
        ]];
    }
}
