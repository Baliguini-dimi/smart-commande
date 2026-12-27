<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * https://developer.jeko.africa/docs/payments/checkout
 * There is no test mode: every payment opened here moves real money.
 */
class JekoService
{
    public const CURRENCY = 'XOF';

    private const BASE_URL = 'https://api.jeko.africa/partner_api';

    /** Jèko wants every amount times 100, even in francs, which have no cents. */
    private const SUBUNITS = 100;

    /** Codes used by Jèko for the operators. */
    private const OPERATORS = [
        PaymentMethod::Wave->value => 'wave',
        PaymentMethod::OrangeMoney->value => 'orange',
        PaymentMethod::Mtn->value => 'mtn',
        PaymentMethod::Moov->value => 'moov',
    ];

    public function isConfigured(): bool
    {
        return filled(config('services.jeko.api_key'))
            && filled(config('services.jeko.api_key_id'))
            && filled(config('services.jeko.store_id'));
    }

    /** @return array<int, PaymentMethod> */
    public static function methods(): array
    {
        return array_map(PaymentMethod::from(...), array_keys(self::OPERATORS));
    }

    /** @return array{success: bool, payment_url?: string, provider_ref?: string, message?: string} */
    public function initiatePayment(string $reference, int $amount, PaymentMethod $method, string $returnUrl): array
    {
        $unavailable = ['success' => false, 'message' => 'Le paiement en ligne est indisponible pour le moment.'];

        if (! $this->isConfigured() || ! isset(self::OPERATORS[$method->value])) {
            return $unavailable;
        }

        $response = $this->call('post', '/payment_requests', [
            'storeId' => config('services.jeko.store_id'),
            'amountCents' => $amount * self::SUBUNITS,
            'currency' => self::CURRENCY,
            'reference' => $reference,
            'paymentDetails' => [
                'type' => 'redirect',
                'data' => [
                    'paymentMethod' => self::OPERATORS[$method->value],
                    // The same page for both: it reads the real state back from Jèko.
                    'successUrl' => $returnUrl,
                    'errorUrl' => $returnUrl,
                ],
            ],
        ]);
        $id = $response?->json('id');
        $url = $response?->json('redirectUrl');

        if ($response?->successful() && is_string($id) && is_string($url) && str_starts_with($url, 'https://')) {
            return ['success' => true, 'payment_url' => $url, 'provider_ref' => $id];
        }

        Log::warning('Jeko refused to open a payment', [
            'reference' => $reference,
            'http_status' => $response?->status(),
            'error' => $response?->json('id'),
            'message' => $response?->json('message'),
        ]);

        return $response?->json('id') === 'payment_method_disabled'
            ? ['success' => false, 'message' => "{$method->label()} est indisponible pour le moment. Choisissez un autre moyen de paiement."]
            : $unavailable;
    }

    /**
     * Asks Jèko for the real state of a payment.
     * Returns null when no reliable answer is available: the caller must change nothing.
     *
     * @return array{status: string, amount: int, currency: string}|null
     */
    public function verifyPayment(string $providerRef, string $reference): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $response = $this->call('get', '/payment_requests/'.rawurlencode($providerRef));
        $status = $response?->json('status');

        if (! $response?->successful() || ! is_string($status) || $response->json('reference') !== $reference) {
            return null;
        }

        $amount = $response->json('transaction.amount.amount');

        // Without the amount received, a success cannot be trusted.
        if ($status === 'success' && ! is_numeric($amount)) {
            Log::critical('Jeko reports a payment without its amount', ['reference' => $reference]);

            return null;
        }

        return [
            'status' => $status,
            'amount' => intdiv((int) $amount, self::SUBUNITS),
            'currency' => (string) $response->json('transaction.amount.currency'),
        ];
    }

    /** Header Jeko-Signature: HMAC SHA-256 of the raw body, in hexadecimal. */
    public function isAuthentic(Request $request): bool
    {
        $secret = (string) config('services.jeko.webhook_secret');

        return $secret !== ''
            && hash_equals(hash_hmac('sha256', $request->getContent(), $secret), (string) $request->header('Jeko-Signature'));
    }

    private function call(string $method, string $path, array $payload = []): ?Response
    {
        try {
            return Http::withHeaders([
                'X-API-KEY' => config('services.jeko.api_key'),
                'X-API-KEY-ID' => config('services.jeko.api_key_id'),
            ])->acceptJson()->connectTimeout(5)->timeout(15)->$method(self::BASE_URL.$path, $payload);
        } catch (ConnectionException) {
            Log::warning('Jeko is unreachable', ['path' => $path]);

            return null;
        }
    }
}
