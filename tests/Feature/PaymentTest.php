<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesRestaurant;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use CreatesRestaurant, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['services.cinetpay.api_key' => 'test-key', 'services.cinetpay.site_id' => 'test-site']);
    }

    private function pendingPayment(): Payment
    {
        $order = $this->createOrder($this->createRestaurant(), 'wave');

        return $order->payments()->create([
            'amount' => 3000, 'method' => 'wave', 'status' => 'pending', 'transaction_id' => 'SCTEST',
        ]);
    }

    private function answer(string $status, int $amount = 3000, string $currency = 'XOF'): array
    {
        return ['code' => '00', 'data' => ['status' => $status, 'amount' => (string) $amount, 'currency' => $currency]];
    }

    private function notify()
    {
        return $this->post('/menu/payment/notify', ['cpm_trans_id' => 'SCTEST']);
    }

    public function test_customer_is_sent_to_the_payment_page(): void
    {
        Http::fake(['*/payment' => Http::response(['code' => '201', 'data' => ['payment_url' => 'https://pay.test/x']], 201)]);
        $order = $this->createOrder($this->createRestaurant(), 'wave');

        $this->postJson("/menu/payment/{$order->public_id}/initiate")
            ->assertOk()
            ->assertJson(['payment_url' => 'https://pay.test/x']);

        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'amount' => 3000, 'status' => 'pending']);
    }

    public function test_accepted_payment_marks_the_order_as_paid(): void
    {
        $payment = $this->pendingPayment();
        Http::fake(['*/payment/check' => Http::response($this->answer('ACCEPTED'))]);

        $this->notify()->assertOk();

        $this->assertSame('success', $payment->refresh()->status);
        $this->assertTrue($payment->order->isPaid());
        $this->assertNotNull($payment->order->paid_at);
    }

    #[DataProvider('wrongAmounts')]
    public function test_wrong_amount_or_currency_is_not_accepted(int $amount, string $currency): void
    {
        $payment = $this->pendingPayment();
        Http::fake(['*/payment/check' => Http::response($this->answer('ACCEPTED', $amount, $currency))]);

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
            ->push($this->answer('WAITING_FOR_CUSTOMER'))
            ->push('unavailable', 503)
            ->pushFailedConnection()
            ->push($this->answer('REFUSED'));

        foreach (['pending', 'pending', 'pending', 'failed'] as $expected) {
            $this->notify()->assertOk();
            $this->assertSame($expected, $payment->refresh()->status);
        }
    }

    public function test_successful_payment_is_final(): void
    {
        $payment = $this->pendingPayment();
        Http::fakeSequence()->push($this->answer('ACCEPTED'))->push($this->answer('REFUSED'));

        $this->notify();
        $this->notify()->assertOk();

        $this->assertSame('success', $payment->refresh()->status);
        Http::assertSentCount(1);
    }

    public function test_notification_input_is_checked(): void
    {
        $this->post('/menu/payment/notify')->assertStatus(400);
        $this->post('/menu/payment/notify', ['cpm_trans_id' => ['x']])->assertStatus(400);
        $this->post('/menu/payment/notify', ['cpm_trans_id' => 'unknown'])->assertNotFound();
    }

    public function test_missing_keys_do_not_break_the_order(): void
    {
        config(['services.cinetpay.api_key' => null]);
        $order = $this->createOrder($this->createRestaurant(), 'wave');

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
            '*/payment' => Http::response(['code' => '201', 'data' => ['payment_url' => 'https://pay.test/x']], 201),
            '*/payment/check' => Http::response($this->answer('ACCEPTED', 15000)),
        ]);

        $this->actingAs($restaurant->user);
        $this->postJson("/dashboard/subscription/{$plan->id}")->assertOk()->assertJson(['payment_url' => 'https://pay.test/x']);
        $this->assertNull($restaurant->refresh()->plan_id);

        $this->get('/dashboard/subscription')->assertOk();

        $restaurant->refresh();
        $this->assertSame($plan->id, $restaurant->plan_id);
        $this->assertTrue($restaurant->subscription_expires_at->equalTo(now()->addDays(10)->addMonthNoOverflow()));
        $this->assertDatabaseHas('subscriptions', ['restaurant_id' => $restaurant->id, 'status' => 'active']);
    }
}
