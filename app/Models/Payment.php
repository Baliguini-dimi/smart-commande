<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'order_id', 'subscription_id', 'amount', 'method',
        'status', 'transaction_id', 'cinetpay_ref',
    ];

    protected $casts = ['amount' => 'integer'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }
}
