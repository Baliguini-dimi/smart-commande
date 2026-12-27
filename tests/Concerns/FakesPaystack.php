<?php

namespace Tests\Concerns;

use App\Models\Restaurant;
use Illuminate\Testing\TestResponse;

/** Answers shaped like https://paystack.com/docs/api. No test calls Paystack. */
trait FakesPaystack
{
    protected function usePaystack(): void
    {
        config([
            'services.paystack.secret_key' => 'sk_test_fake',
            'services.paystack.webhook_secret' => 'whsec_fake',
            'services.paystack.receipt_email' => 'recus@example.test',
        ]);
    }

    protected function createOnlineRestaurant(string $account = 'ACCT_test1'): Restaurant
    {
        $restaurant = $this->createRestaurant();
        $restaurant->forceFill(['paystack_subaccount' => $account])->save();

        return $restaurant;
    }

    protected function paystackPage(): array
    {
        return ['status' => true, 'data' => ['authorization_url' => 'https://pay.test/x']];
    }

    protected function paystackAnswer(string $reference, string $status, int $amount = 3000, string $currency = 'XOF'): array
    {
        return ['status' => true, 'data' => [
            'status' => $status, 'reference' => $reference, 'amount' => $amount * 100, 'currency' => $currency,
        ]];
    }

    protected function paystackWebhook(mixed $reference, string $event = 'charge.success', ?string $signature = null): TestResponse
    {
        $body = json_encode(['event' => $event, 'data' => ['reference' => $reference]]);
        $time = now()->getTimestamp();
        $signature ??= "t=$time,v1=whk_1:".hash_hmac('sha512', "$time.$body", 'whsec_fake');

        return $this->sendWebhook($body, ['HTTP_PAYSTACK_SIGNATURE' => $signature]);
    }

    protected function sendWebhook(string $body, array $headers): TestResponse
    {
        return $this->call('POST', '/paystack/webhook', server: $headers + ['CONTENT_TYPE' => 'application/json'], content: $body);
    }
}
