<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesRestaurant;
use Tests\Concerns\FakesPaystack;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use CreatesRestaurant, FakesPaystack, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->usePaystack();
    }

    private function pendingPayment(): Payment
    {
        $order = $this->createOrder($this->createOnlineRestaurant(), 'wave');

        return $order->payments()->create([
            'amount' => 3000, 'method' => 'wave', 'status' => 'pending', 'transaction_id' => 'SCTEST',
        ]);
    }

    private function answer(string $status, int $amount = 3000, string $currency = 'XOF'): array
    {
        return $this->paystackAnswer('SCTEST', $status, $amount, $currency);
    }

    private function notify()
    {
        return $this->paystackWebhook('SCTEST');
    }

    public function test_customer_is_sent_to_the_payment_page(): void
    {
        Http::fake(['*/transaction/initialize' => Http::response($this->paystackPage())]);
        $order = $this->createOrder($this->createOnlineRestaurant(), 'wave');

        $this->postJson("/menu/payment/{$order->public_id}/initiate")
            ->assertOk()
            ->assertJson(['payment_url' => 'https://pay.test/x']);

        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'amount' => 3000, 'status' => 'pending']);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer sk_test_fake')
            && $request['amount'] === 300000
            && $request['currency'] === 'XOF'
            && $request['channels'] === ['mobile_money']
            && $request['subaccount'] === 'ACCT_test1'
            && $request['bearer'] === 'subaccount');
    }

    public function test_accepted_payment_marks_the_order_as_paid(): void
    {
        $payment = $this->pendingPayment();
        Http::fake(['*/transaction/verify/SCTEST' => Http::response($this->answer('success'))]);

        $this->notify()->assertOk();

        $this->assertSame('success', $payment->refresh()->status);
        $this->assertTrue($payment->order->isPaid());
        $this->assertNotNull($payment->order->paid_at);
    }

    #[DataProvider('wrongAmounts')]
    public function test_wrong_amount_or_currency_is_not_accepted(int $amount, string $currency): void
    {
        $payment = $this->pendingPayment();
        Http::fake(['*/transaction/verify/SCTEST' => Http::response($this->answer('success', $amount, $currency))]);

        $this->notify();

        $this->assertSame('mismatch', $payment->refresh()->status);
        $this->assertFalse($payment->order->isPaid());
    }

    public static function wrongAmounts(): array
    {
        return ['too low' => [5, 'XOF'], 'other currency' => [3000, 'GNF']];
    }

    public function test_waiting_refused_and_unreachable_states(): void
    {
        $payment = $this->pendingPayment();
        Http::fakeSequence()
            ->push($this->answer('abandoned'))
            ->push('unavailable', 503)
            ->pushFailedConnection()
            ->push($this->answer('failed'));

        // An error asks Paystack to send the event again.
        foreach (['pending', 'pending', 'pending', 'failed'] as $expected) {
            $this->notify()->assertStatus(503);
            $this->assertSame($expected, $payment->refresh()->status);
        }
    }

    public function test_successful_payment_is_final(): void
    {
        $payment = $this->pendingPayment();
        Http::fakeSequence()->push($this->answer('success'))->push($this->answer('failed'));

        $this->notify();
        $this->notify()->assertOk();

        $this->assertSame('success', $payment->refresh()->status);
        Http::assertSentCount(1);
    }

    public function test_missing_keys_do_not_break_the_order(): void
    {
        config(['services.paystack.secret_key' => null]);
        $order = $this->createOrder($this->createOnlineRestaurant(), 'wave');

        $this->postJson("/menu/payment/{$order->public_id}/initiate")->assertStatus(503)->assertJson(['success' => false]);
    }

    public function test_manager_can_collect_cash_once(): void
    {
        $restaurant = $this->createRestaurant();
        $order = $this->createOrder($restaurant);

        $this->actingAs($restaurant->user);
        $this->patch("/dashboard/orders/{$order->id}/pay", ['method' => 'cash'])->assertRedirect();
        $this->patch("/dashboard/orders/{$order->id}/pay", ['method' => 'cash']);

        $this->assertTrue($order->refresh()->isPaid());
        $this->assertSame(1, $order->payments()->count());
        $this->get('/dashboard')->assertSeeText('3 000 F');
    }

    public function test_manager_cannot_collect_for_another_restaurant(): void
    {
        $order = $this->createOrder($this->createRestaurant());

        $this->actingAs($this->createRestaurant()->user)
            ->patch("/dashboard/orders/{$order->id}/pay", ['method' => 'cash'])
            ->assertForbidden();

        $this->assertFalse(Order::find($order->id)->isPaid());
    }

    public function test_paid_subscription_is_activated_and_keeps_remaining_days(): void
    {
        $this->freezeSecond();
        $plan = Plan::create(['name' => 'Pro', 'price_monthly' => 15000, 'max_tables' => 5, 'max_menus' => 2]);
        $restaurant = $this->createRestaurant(['subscription_expires_at' => now()->addDays(10)]);
        Http::fake([
            '*/transaction/initialize' => Http::response($this->paystackPage()),
            '*/transaction/verify/*' => fn ($request) => Http::response($this->paystackAnswer(basename($request->url()), 'success', 15000)),
        ]);

        $this->actingAs($restaurant->user);
        $this->postJson("/dashboard/subscription/{$plan->id}", ['months' => 1])->assertOk()->assertJson(['payment_url' => 'https://pay.test/x']);
        $this->assertNull($restaurant->refresh()->plan_id);

        $this->get('/dashboard/subscription')->assertOk();

        $restaurant->refresh();
        $this->assertSame($plan->id, $restaurant->plan_id);
        $this->assertTrue($restaurant->subscription_expires_at->equalTo(now()->addDays(10)->addMonthNoOverflow()));
        $this->assertDatabaseHas('subscriptions', ['restaurant_id' => $restaurant->id, 'status' => 'active']);
    }
}
