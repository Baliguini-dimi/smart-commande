<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'restaurant_id', 'restaurant_table_id', 'table_number', 'status',
        'total_amount', 'payment_method', 'payment_status', 'paid_at', 'client_note',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
        'total_amount' => 'integer',
    ];

    protected static function booted(): void
    {
        // Random identifier used in public URLs, so orders cannot be guessed.
        static::creating(function (Order $order) {
            $order->public_id ??= (string) Str::uuid();
        });
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function restaurant()
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function restaurantTable()
    {
        return $this->belongsTo(RestaurantTable::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
