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
    /** Paystack does not offer Moov Money in Côte d'Ivoire. */
    private const ONLINE = [PaymentMethod::Wave, PaymentMethod::OrangeMoney, PaymentMethod::Mtn];

    public function __construct(
        private PaystackService $paystack,
        private SubscriptionService $subscriptions,
    ) {}

    /** Without its own Paystack account, the restaurant is paid at the till: the platform never holds its money. */
    public function acceptsOnline(Order $order): bool
    {
        return $this->paystack->isConfigured()
            && filled($order->restaurant->paystack_subaccount)
            && in_array(PaymentMethod::tryFrom($order->payment_method), self::ONLINE, true);
    }

    public function startForOrder(Order $order): array
    {
        if (! $this->acceptsOnline($order)) {
            return ['success' => false, 'message' => 'Ce restaurant ne reçoit pas les paiements en ligne. Vous réglez sur place.'];
        }

        return $this->start(
            ['order_id' => $order->id, 'method' => $order->payment_method, 'amount' => $order->total_amount],
            // Shown to the customer by Paystack, hence the address of the platform and not of a person.
            config('services.paystack.receipt_email'),
            route('client.payment.return', $order),
            ['mobile_money'],
            $order->restaurant->paystack_subaccount,
        );
    }

    public function startForSubscription(Restaurant $restaurant, Plan $plan, int $months, string $email): array
    {
        $subscription = $this->subscriptions->createPending($restaurant, $plan, $months);

        return $this->start(
            ['subscription_id' => $subscription->id, 'method' => 'mobile_money', 'amount' => $plan->priceFor($months)],
            $email,
            route('gerant.subscription'),
            ['mobile_money', 'card'],
        );
    }

    /**
     * Settles a payment from Paystack's own answer, never from the incoming request.
     * Safe to call several times: a successful payment is final.
     */
    public function refresh(Payment $payment): Payment
    {
        if ($payment->status === 'success' || ! $payment->transaction_id) {
            return $payment;
        }

        $check = $this->paystack->verifyPayment($payment->transaction_id);

        if ($check === null) {
            return $payment;
        }

        return DB::transaction(function () use ($payment, $check) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);

            if ($payment->status === 'success') {
                return $payment;
            }

            if (in_array($check['status'], ['failed', 'reversed'], true)) {
                $payment->update(['status' => 'failed']);

                return $payment;
            }

            if ($check['status'] !== 'success') {
                return $payment;
            }

            if ($check['amount'] < $payment->amount || $check['currency'] !== PaystackService::CURRENCY) {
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

    private function start(array $attributes, string $email, string $returnUrl, array $channels, ?string $subaccount = null): array
    {
        // Stored before calling Paystack, so a fast notification always finds its payment.
        $payment = Payment::create($attributes + [
            'status' => 'pending',
            'transaction_id' => 'AG'.Str::upper(Str::random(18)),
        ]);

        $result = $this->paystack->initiatePayment(
            reference: $payment->transaction_id,
            amount: $payment->amount,
            email: $email,
            returnUrl: $returnUrl,
            channels: $channels,
            subaccount: $subaccount,
        );

        if (! $result['success']) {
            $payment->update(['status' => 'failed']);
        }

        return $result;
    }
}
