<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['restaurant_id', 'user_id', 'user_name', 'action', 'description'];

    /** Keeps a readable trace of sensitive actions, even after the account is gone. */
    public static function record(string $action, string $description, ?int $restaurantId = null): void
    {
        $user = auth()->user();

        self::create([
            'restaurant_id' => $restaurantId ?? $user?->restaurant_id,
            'user_id' => $user?->id,
            'user_name' => $user?->name,
            'action' => $action,
            'description' => mb_substr($description, 0, 255),
        ]);
    }
}
