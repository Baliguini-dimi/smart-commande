<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    /** States that a later answer from Paystack may still change. */
    public const OPEN = ['pending', 'failed'];

    protected $fillable = [
        'order_id', 'subscription_id', 'amount', 'method',
        'status', 'transaction_id', 'cinetpay_ref', 'cash_session_id', 'received_by',
    ];

    protected $casts = ['amount' => 'integer'];

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }
}
