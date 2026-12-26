<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function initiate(Order $order)
    {
        if ($order->isPaid()) {
            return response()->json(['success' => false, 'message' => 'Cette commande est déjà payée.'], 409);
        }

        if ($order->isCancelled() || $order->payment_status !== 'pending') {
            return response()->json(['success' => false, 'message' => 'Cette commande ne peut plus être payée. Adressez-vous au restaurant.'], 409);
        }

        if ($order->payment_method === 'cash') {
            return response()->json([
                'success' => true,
                'type' => 'cash',
                'message' => 'Paiement en espèces : réglez à la caisse.',
            ]);
        }

        $result = $this->payments->startForOrder($order);

        if (! $result['success']) {
            return response()->json(['success' => false, 'message' => $result['message']], 503);
        }

        return response()->json([
            'success' => true,
            'type' => 'mobile_money',
            'payment_url' => $result['payment_url'],
        ]);
    }

    // CinetPay may send the customer back with GET or POST.
    public function return(Order $order)
    {
        $payment = $order->payments()->latest('id')->first();

        if ($payment) {
            $this->payments->refresh($payment);
        }

        return redirect()->route('client.track', $order);
    }

    // Only a signal: the real state is always read from CinetPay.
    public function notify(Request $request)
    {
        $transactionId = $request->input('cpm_trans_id');

        if (! is_string($transactionId) || $transactionId === '') {
            return response('Missing transaction', 400);
        }

        $payment = Payment::where('transaction_id', $transactionId)->first();

        if (! $payment) {
            return response('Payment not found', 404);
        }

        $this->payments->refresh($payment);

        return response('OK');
    }
}
