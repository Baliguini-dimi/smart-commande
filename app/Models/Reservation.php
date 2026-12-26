<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Reservation extends Model
{
    public const STATUSES = [
        'pending' => 'À confirmer',
        'confirmed' => 'Confirmée',
        'honored' => 'Client arrivé',
        'declined' => 'Refusée',
    ];

    protected $fillable = ['restaurant_id', 'name', 'phone', 'guests', 'reserved_at', 'note', 'status'];

    protected $attributes = ['status' => 'pending'];

    protected $casts = ['reserved_at' => 'datetime', 'guests' => 'integer'];

    protected static function booted(): void
    {
        static::creating(fn (Reservation $reservation) => $reservation->public_id ??= (string) Str::uuid());
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
