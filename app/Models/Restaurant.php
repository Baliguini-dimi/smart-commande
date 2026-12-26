<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Restaurant extends Model
{
    protected $fillable = [
        'user_id', 'plan_id', 'name', 'slug', 'logo', 'cover',
        'address', 'city', 'opening_hours', 'phone', 'description', 'story',
        'primary_color', 'is_active', 'subscription_expires_at',
        'accepts_takeaway', 'accepts_delivery', 'accepts_reservations', 'is_taking_orders',
    ];

    protected $casts = [
        'subscription_expires_at' => 'datetime',
        'is_active' => 'boolean',
        'accepts_takeaway' => 'boolean',
        'accepts_delivery' => 'boolean',
        'accepts_reservations' => 'boolean',
        'is_taking_orders' => 'boolean',
    ];

    protected $attributes = [
        'is_active' => true,
        'is_taking_orders' => true,
        'accepts_takeaway' => false,
        'accepts_delivery' => false,
        'accepts_reservations' => false,
    ];

    protected static function booted(): void
    {
        static::creating(function (Restaurant $restaurant) {
            if (empty($restaurant->slug)) {
                $restaurant->slug = Str::slug($restaurant->name).'-'.Str::lower(Str::random(5));
            }
        });

        static::created(function (Restaurant $restaurant) {
            User::whereKey($restaurant->user_id)->update(['restaurant_id' => $restaurant->id]);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function team(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function menus(): HasMany
    {
        return $this->hasMany(Menu::class);
    }

    public function tables(): HasMany
    {
        return $this->hasMany(RestaurantTable::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function deliveryZones(): HasMany
    {
        return $this->hasMany(DeliveryZone::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function cashSessions(): HasMany
    {
        return $this->hasMany(CashSession::class);
    }

    public function openCashSession(): ?CashSession
    {
        return $this->cashSessions()->whereNull('closed_at')->latest('id')->first();
    }

    public function hasActiveSubscription(): bool
    {
        return $this->subscription_expires_at
            && $this->subscription_expires_at->isFuture();
    }
}
