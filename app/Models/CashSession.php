<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashSession extends Model
{
    protected $fillable = [
        'restaurant_id', 'opened_by', 'closed_by', 'opening_float', 'expected_amount',
        'counted_amount', 'note', 'opened_at', 'closed_at',
    ];

    protected $casts = [
        'opening_float' => 'integer',
        'expected_amount' => 'integer',
        'counted_amount' => 'integer',
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    /** Opening float plus everything received, minus cash refunds (stored as negative amounts). */
    public function currentAmount(): int
    {
        return $this->opening_float + (int) $this->payments()->where('method', 'cash')->sum('amount');
    }

    public function difference(): ?int
    {
        return $this->closed_at ? $this->counted_amount - $this->expected_amount : null;
    }
}
