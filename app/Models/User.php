<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    // ─── Vérifications de rôle ───────────────────
    public function isGerant(): bool
    {
        return $this->role === 'gerant';
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    // ─── Relations ───────────────────────────────
    public function restaurant()
    {
        return $this->hasOne(Restaurant::class);
    }
}
