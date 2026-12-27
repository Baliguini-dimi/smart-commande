<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** https://paystack.com/docs/api/transaction and https://paystack.com/docs/payments/webhooks */
class PaystackService
{
    public const CURRENCY = 'XOF';

    private const BASE_URL = 'https://api.paystack.co';

    /** Paystack wants every amount times 100, even in francs, which have no cents. */
    private const SUBUNITS = 100;

    private const SIGNATURE_TOLERANCE = 300;

    public function isConfigured(): bool
    {
        return filled($this->key()) && ! $this->isTestKeyInProduction();
    }

    /**
     * @param  array<int, string>  $channels
     * @return array{success: bool, payment_url?: string, message?: string}
     */
    public function initiatePayment(
        string $reference,
        int $amount,
        string $email,
        string $returnUrl,
        array $channels,
        ?string $subaccount = null,
    ): array {
        $unavailable = ['success' => false, 'message' => 'Le paiement en ligne est indisponible pour le moment.'];

        if (! $this->isConfigured()) {
            return $unavailable;
        }

        $response = $this->call('post', '/transaction/initialize', [
            'reference' => $reference,
            'amount' => $amount * self::SUBUNITS,
            'currency' => self::CURRENCY,
            'email' => $email,
            'callback_url' => $returnUrl,
            'channels' => $channels,
            // The restaurant receives the money and pays the fee of Paystack.
            ...($subaccount ? ['subaccount' => $subaccount, 'bearer' => 'subaccount'] : []),
        ]);
        $url = $response?->json('data.authorization_url');

        if ($response?->successful() && $response->json('status') === true && is_string($url) && str_starts_with($url, 'https://')) {
            return ['success' => true, 'payment_url' => $url];
        }

        Log::warning('Paystack refused to open a payment', [
            'reference' => $reference,
            'http_status' => $response?->status(),
            'message' => $response?->json('message'),
        ]);

        return $unavailable;
    }

    /**
     * Asks Paystack for the real state of a transaction.
     * Returns null when no reliable answer is available: the caller must change nothing.
     *
     * @return array{status: string, amount: int, currency: string}|null
     */
    public function verifyPayment(string $reference): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $response = $this->call('get', '/transaction/verify/'.rawurlencode($reference));
        $data = $response?->json('data');

        if (! $response?->successful() || ! is_array($data) || empty($data['status']) || ($data['reference'] ?? null) !== $reference) {
            return null;
        }

        return [
            'status' => (string) $data['status'],
            'amount' => intdiv((int) ($data['amount'] ?? 0), self::SUBUNITS),
            'currency' => (string) ($data['currency'] ?? ''),
        ];
    }

    /**
     * Account of a restaurant, created by the platform in the Paystack dashboard.
     *
     * @return array{name: string, active: bool, currency: string, platform_share: float}|null
     */
    public function findSubaccount(string $code): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $response = $this->call('get', '/subaccount/'.rawurlencode($code));
        $data = $response?->json('data');

        if (! $response?->successful() || ! is_array($data) || ($data['subaccount_code'] ?? null) !== $code) {
            return null;
        }

        return [
            'name' => (string) ($data['business_name'] ?? ''),
            'active' => (bool) ($data['active'] ?? false),
            'currency' => (string) ($data['currency'] ?? ''),
            'platform_share' => (float) ($data['percentage_charge'] ?? 0),
        ];
    }

    public function isAuthentic(Request $request): bool
    {
        $body = $request->getContent();

        if ($secret = config('services.paystack.webhook_secret')) {
            return $this->matchesSigningSecret((string) $request->header('Paystack-Signature'), $body, $secret);
        }

        // Accounts without a signing secret still use the secret key.
        return filled($this->key())
            && hash_equals(hash_hmac('sha512', $body, $this->key()), (string) $request->header('X-Paystack-Signature'));
    }

    /** Header: t=1760270400,v1=whk_id:signature. Several signatures may be present while a secret is replaced. */
    private function matchesSigningSecret(string $header, string $body, string $secret): bool
    {
        $time = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$name, $value] = array_pad(explode('=', trim($part), 2), 2, '');

            if ($name === 't') {
                if ($time !== null || ! ctype_digit($value)) {
                    return false;
                }
                $time = $value;
            } elseif ($name === 'v1' && str_contains($value, ':')) {
                $signatures[] = explode(':', $value, 2)[1];
            }
        }

        if ($time === null || abs(now()->getTimestamp() - (int) $time) > self::SIGNATURE_TOLERANCE) {
            return false;
        }

        $expected = hash_hmac('sha512', $time.'.'.$body, $secret);

        return collect($signatures)->contains(fn (string $signature) => hash_equals($expected, $signature));
    }

    private function call(string $method, string $path, array $payload = []): ?Response
    {
        try {
            return Http::withToken($this->key())->acceptJson()->connectTimeout(5)->timeout(15)
                ->$method(self::BASE_URL.$path, $payload);
        } catch (ConnectionException) {
            Log::warning('Paystack is unreachable', ['path' => strtok($path, '?')]);

            return null;
        }
    }

    private function key(): string
    {
        return (string) config('services.paystack.secret_key');
    }

    /** Payments made with a test key are free: they must never settle a real order. */
    private function isTestKeyInProduction(): bool
    {
        return app()->isProduction() && str_starts_with($this->key(), 'sk_test_');
    }
}
