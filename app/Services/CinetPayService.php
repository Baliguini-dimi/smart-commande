<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CinetPayService
{
    public const CURRENCY = 'XOF';

    private const BASE_URL = 'https://api-checkout.cinetpay.com/v2';

    public function isConfigured(): bool
    {
        return filled(config('services.cinetpay.api_key')) && filled(config('services.cinetpay.site_id'));
    }

    /**
     * @return array{success: bool, payment_url?: string, message?: string}
     */
    public function initiatePayment(
        string $transactionId,
        int $amount,
        string $description,
        string $returnUrl,
        string $notifyUrl,
    ): array {
        $unavailable = ['success' => false, 'message' => 'Le paiement mobile est indisponible pour le moment.'];

        if (! $this->isConfigured()) {
            return $unavailable;
        }

        $response = $this->post('/payment', [
            'transaction_id' => $transactionId,
            'amount' => $amount,
            'currency' => self::CURRENCY,
            'description' => $description,
            'return_url' => $returnUrl,
            'notify_url' => $notifyUrl,
            'channels' => 'MOBILE_MONEY',
            'lang' => 'FR',
        ]);

        if ($response?->successful()
            && (string) $response->json('code') === '201'
            && filled($response->json('data.payment_url'))) {
            return ['success' => true, 'payment_url' => $response->json('data.payment_url')];
        }

        Log::warning('CinetPay refused to open a payment', [
            'transaction_id' => $transactionId,
            'http_status' => $response?->status(),
            'code' => $response?->json('code'),
        ]);

        return $unavailable;
    }

    /**
     * Asks CinetPay for the real state of a transaction.
     * Returns null when no reliable answer is available: the caller must change nothing.
     *
     * @return array{status: string, amount: int, currency: string}|null
     */
    public function verifyPayment(string $transactionId): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $response = $this->post('/payment/check', ['transaction_id' => $transactionId]);
        $data = $response?->json('data');

        if (! $response?->successful() || ! is_array($data) || empty($data['status'])) {
            return null;
        }

        return [
            'status' => (string) $data['status'],
            'amount' => (int) ($data['amount'] ?? 0),
            'currency' => (string) ($data['currency'] ?? ''),
        ];
    }

    private function post(string $path, array $payload): ?Response
    {
        try {
            return $this->client()->post(self::BASE_URL.$path, $payload + [
                'apikey' => config('services.cinetpay.api_key'),
                'site_id' => config('services.cinetpay.site_id'),
            ]);
        } catch (ConnectionException) {
            Log::warning('CinetPay is unreachable', ['path' => $path]);

            return null;
        }
    }

    private function client(): PendingRequest
    {
        return Http::acceptJson()->connectTimeout(5)->timeout(15);
    }
}
