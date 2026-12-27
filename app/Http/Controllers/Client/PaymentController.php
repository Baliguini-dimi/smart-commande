<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\PaymentService;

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

    /** Opening this page proves nothing: the state is read back from Paystack. */
    public function return(Order $order)
    {
        $payment = $order->payments()->latest('id')->first();

        if ($payment) {
            $this->payments->refresh($payment);
        }

        return redirect()->route('client.track', $order);
    }
}
