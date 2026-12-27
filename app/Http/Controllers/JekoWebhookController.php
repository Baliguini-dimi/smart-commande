<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\JekoService;
use App\Services\PaymentService;
use Illuminate\Http\Request;

/** Only a signal: the real state is always read back from Jèko. */
class JekoWebhookController extends Controller
{
    public function __invoke(Request $request, JekoService $jeko, PaymentService $payments)
    {
        abort_unless($jeko->isAuthentic($request), 401);

        $reference = $request->json('transactionDetails.reference');

        if ($request->json('transactionType') === 'payment' && is_string($reference)) {
            $payment = Payment::where('transaction_id', $reference)->first();
            $payment && $payments->refresh($payment);
        }

        // Always a success: Jèko closes a webhook after 15 errors in a row, and
        // only tries again for three seconds. The payments:check command does the rest.
        return response('OK');
    }
}
