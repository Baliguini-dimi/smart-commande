<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'restaurant_id', 'restaurant_table_id', 'table_number', 'type', 'taken_by', 'status',
        'customer_name', 'customer_phone', 'delivery_zone', 'delivery_address', 'delivery_fee',
        'total_amount', 'payment_method', 'payment_status', 'paid_at', 'client_note',
        'ready_at', 'served_at', 'cancelled_at', 'cancel_reason',
    ];

    protected $attributes = ['type' => 'dine_in', 'delivery_fee' => 0];

    protected $casts = [
        'paid_at' => 'datetime',
        'ready_at' => 'datetime',
        'served_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'total_amount' => 'integer',
        'delivery_fee' => 'integer',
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

    public function isCancelled(): bool
    {
        return $this->status === OrderStatus::Cancelled->value;
    }

    public function statusLabel(): string
    {
        return OrderStatus::from($this->status)->label();
    }

    /** Where the order goes: table, counter or delivery area. */
    public function destination(): string
    {
        return match (OrderType::from($this->type)) {
            OrderType::DineIn => 'Table '.$this->table_number,
            OrderType::Takeaway => 'À emporter',
            OrderType::Delivery => 'Livraison '.$this->delivery_zone,
        };
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function restaurantTable(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class);
    }

    public function taker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'taken_by');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
