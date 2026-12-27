<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Console\Command;

/** Finds the payments whose notification never arrived. */
class CheckPendingPayments extends Command
{
    protected $signature = 'payments:check {--hours=1 : Age of the oldest payment to check}';

    protected $description = 'Read the unfinished online payments back from Paystack';

    public function handle(PaymentService $payments): int
    {
        $settled = 0;

        // A failed attempt may still succeed: the customer can try again on the same Paystack page.
        Payment::whereIn('status', Payment::OPEN)
            ->whereNotNull('transaction_id')
            ->whereBetween('created_at', [now()->subHours((int) $this->option('hours')), now()->subMinutes(2)])
            ->chunkById(100, function ($chunk) use ($payments, &$settled) {
                foreach ($chunk as $payment) {
                    $settled += (int) ($payments->refresh($payment)->status === 'success');
                }
            });

        $this->info("$settled payment(s) settled.");

        return self::SUCCESS;
    }
}
