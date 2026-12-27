<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\PaystackService;
use Illuminate\Http\Request;

/** Only a signal: the real state is always read back from Paystack. */
class PaystackWebhookController extends Controller
{
    public function __invoke(Request $request, PaystackService $paystack, PaymentService $payments)
    {
        abort_unless($paystack->isAuthentic($request), 401);

        $reference = $request->json('data.reference');

        if ($request->json('event') !== 'charge.success' || ! is_string($reference)) {
            return response('Ignored');
        }

        // Unknown references may belong to another use of the same account: no need to send them again.
        if (! $payment = Payment::where('transaction_id', $reference)->first()) {
            return response('Unknown');
        }

        // Paystack sends the event again for 72 hours when the answer is an error.
        return $payments->refresh($payment)->isOpen() ? response('Try again', 503) : response('OK');
    }
}
