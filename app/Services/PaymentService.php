<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Restaurant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(
        private CinetPayService $cinetPay,
        private SubscriptionService $subscriptions,
    ) {}

    public function startForOrder(Order $order): array
    {
        return $this->start(
            ['order_id' => $order->id, 'method' => $order->payment_method, 'amount' => $order->total_amount],
            'Commande '.$order->id.' Table '.$order->table_number,
            route('client.payment.return', $order),
        );
    }

    public function startForSubscription(Restaurant $restaurant, Plan $plan): array
    {
        $subscription = $this->subscriptions->createPending($restaurant, $plan);

        return $this->start(
            ['subscription_id' => $subscription->id, 'method' => 'mobile_money', 'amount' => (int) $plan->price_monthly],
            'Abonnement '.$plan->name,
            route('gerant.subscription'),
        );
    }

    /**
     * Settles a payment from CinetPay's own answer, never from the incoming request.
     * Safe to call several times: a successful payment is final.
     */
    public function refresh(Payment $payment): Payment
    {
        if ($payment->status === 'success' || ! $payment->transaction_id) {
            return $payment;
        }

        $check = $this->cinetPay->verifyPayment($payment->transaction_id);

        if ($check === null) {
            return $payment;
        }

        return DB::transaction(function () use ($payment, $check) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);

            if ($payment->status === 'success') {
                return $payment;
            }

            if ($check['status'] === 'REFUSED') {
                $payment->update(['status' => 'failed']);

                return $payment;
            }

            if ($check['status'] !== 'ACCEPTED') {
                return $payment;
            }

            if ($check['amount'] < $payment->amount || $check['currency'] !== CinetPayService::CURRENCY) {
                $payment->update(['status' => 'mismatch']);
                Log::critical('Payment amount or currency does not match', [
                    'payment_id' => $payment->id,
                    'expected' => $payment->amount,
                    'received' => $check['amount'],
                    'currency' => $check['currency'],
                ]);

                return $payment;
            }

            $payment->update(['status' => 'success']);
            $payment->order_id ? $this->settleOrder($payment) : $this->subscriptions->activate($payment->subscription);

            return $payment;
        });
    }

    public function recordCash(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if ($order->isPaid()) {
                return;
            }

            $order->payments()->create([
                'amount' => $order->total_amount,
                'method' => 'cash',
                'status' => 'success',
            ]);
            $order->update(['payment_status' => 'paid', 'payment_method' => 'cash', 'paid_at' => now()]);
        });
    }

    private function settleOrder(Payment $payment): void
    {
        $order = Order::lockForUpdate()->findOrFail($payment->order_id);

        if ($order->isPaid()) {
            Log::critical('Order paid twice, a refund may be due', ['order_id' => $order->id, 'payment_id' => $payment->id]);

            return;
        }

        $order->update(['payment_status' => 'paid', 'paid_at' => now()]);
    }

    private function start(array $attributes, string $description, string $returnUrl): array
    {
        // Stored before calling CinetPay, so a fast notification always finds its payment.
        $payment = Payment::create($attributes + [
            'status' => 'pending',
            'transaction_id' => 'SC'.Str::upper(Str::random(18)),
        ]);

        $result = $this->cinetPay->initiatePayment(
            transactionId: $payment->transaction_id,
            amount: $payment->amount,
            description: $description,
            returnUrl: $returnUrl,
            notifyUrl: route('client.payment.notify'),
        );

        if (! $result['success']) {
            $payment->update(['status' => 'failed']);
        }

        return $result;
    }
}
