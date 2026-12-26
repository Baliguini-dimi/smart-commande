<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\Permission;
use App\Models\ActivityLog;
use App\Models\CashSession;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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
            'Commande '.$order->id.' '.$order->destination(),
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

    /** Payment received by a member of the team: cash, or a transfer to the restaurant's own mobile account. */
    public function recordAtCounter(Order $order, PaymentMethod $method, User $user): void
    {
        DB::transaction(function () use ($order, $method, $user) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if ($order->isPaid()) {
                return;
            }

            if ($order->isCancelled()) {
                throw ValidationException::withMessages(['order' => 'Cette commande est annulée.']);
            }

            $order->payments()->create([
                'amount' => $order->total_amount,
                'method' => $method->value,
                'status' => 'success',
                'cash_session_id' => $this->lockOpenSession($order->restaurant_id)->id,
                'received_by' => $user->id,
            ]);
            $order->update(['payment_status' => 'paid', 'payment_method' => $method->value, 'paid_at' => now()]);
        });
    }

    /** Stored as a negative payment, so the till and the history stay exact. */
    public function refund(Order $order, User $user): void
    {
        DB::transaction(function () use ($order, $user) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if (! $order->isPaid()) {
                return;
            }

            if (! $user->hasPermission(Permission::RefundOrders)) {
                throw ValidationException::withMessages(['order' => 'Seul un gérant peut annuler une commande déjà payée.']);
            }

            $order->payments()->create([
                'amount' => -$order->total_amount,
                'method' => $order->payment_method,
                'status' => 'success',
                'cash_session_id' => $order->payment_method === PaymentMethod::Cash->value
                    ? $this->lockOpenSession($order->restaurant_id)->id
                    : null,
                'received_by' => $user->id,
            ]);
            $order->update(['payment_status' => 'refunded']);
            ActivityLog::record('order.refunded', "Commande #{$order->id} remboursée : {$order->total_amount} FCFA", $order->restaurant_id);
        });
    }

    private function lockOpenSession(int $restaurantId): CashSession
    {
        // Same lock as closing the till: a payment can never slip in after the count.
        // Nothing of the restaurant may be read before it, or MySQL would answer from an older snapshot.
        Restaurant::lockForUpdate()->findOrFail($restaurantId);

        return CashSession::where('restaurant_id', $restaurantId)->whereNull('closed_at')->lockForUpdate()->latest('id')->first()
            ?? throw ValidationException::withMessages(['order' => "Ouvrez la caisse avant d'encaisser."]);
    }

    private function settleOrder(Payment $payment): void
    {
        $order = Order::lockForUpdate()->findOrFail($payment->order_id);

        if ($order->payment_status !== 'pending') {
            $this->reportRefundDue($order, $payment, 'déjà réglée');

            return;
        }

        // Marked as paid all the same: the manager then sees the button to refund it.
        if ($order->isCancelled()) {
            $this->reportRefundDue($order, $payment, 'annulée');
        }

        $order->update(['payment_status' => 'paid', 'paid_at' => now()]);
    }

    private function reportRefundDue(Order $order, Payment $payment, string $state): void
    {
        ActivityLog::record('payment.refund_due', "À rembourser : {$payment->amount} FCFA reçus en ligne pour la commande #{$order->id}, $state", $order->restaurant_id);
        Log::critical('Online payment received for a closed order, a refund is due', ['order_id' => $order->id, 'payment_id' => $payment->id]);
    }

    private function start(array $attributes, string $description, string $returnUrl): array
    {
        // Stored before calling CinetPay, so a fast notification always finds its payment.
        $payment = Payment::create($attributes + [
            'status' => 'pending',
            'transaction_id' => 'AG'.Str::upper(Str::random(18)),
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
