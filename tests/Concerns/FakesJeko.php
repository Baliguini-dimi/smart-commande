<?php

namespace Tests\Concerns;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Testing\TestResponse;

/** Answers shaped like https://developer.jeko.africa. No test calls Jèko. */
trait FakesJeko
{
    protected function useJeko(): void
    {
        config([
            'services.jeko.api_key' => 'key-fake',
            'services.jeko.api_key_id' => 'id-fake',
            'services.jeko.store_id' => 'store-fake',
            'services.jeko.webhook_secret' => 'secret-fake',
        ]);
    }

    protected function onlinePayment(Order $order, string $reference): Payment
    {
        return $order->payments()->create([
            'amount' => 3000, 'method' => 'wave', 'status' => 'pending',
            'transaction_id' => $reference, 'provider_ref' => "id-$reference",
        ]);
    }

    protected function jekoPage(): array
    {
        return ['id' => 'request-1', 'status' => 'pending', 'redirectUrl' => 'https://pay.test/x'];
    }

    protected function jekoAnswer(string $reference, string $status, int $amount = 3000, string $currency = 'XOF'): array
    {
        return ['id' => "id-$reference", 'reference' => $reference, 'status' => $status] + ($status === 'success'
            ? ['transaction' => ['amount' => ['amount' => $amount * 100, 'currency' => $currency], 'status' => 'success']]
            : []);
    }

    protected function jekoWebhook(mixed $reference, string $type = 'payment', ?string $signature = null): TestResponse
    {
        $body = json_encode(['transactionType' => $type, 'status' => 'success', 'transactionDetails' => ['reference' => $reference]]);

        return $this->call('POST', '/jeko/webhook', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_JEKO_SIGNATURE' => $signature ?? hash_hmac('sha256', $body, 'secret-fake'),
        ], content: $body);
    }
}
