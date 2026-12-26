<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RestaurantTable extends Model
{
    protected $fillable = ['restaurant_id', 'number', 'zone', 'qr_code_path', 'is_active', 'waiter_called_at'];

    protected $hidden = ['access_code'];

    protected $casts = ['is_active' => 'boolean', 'waiter_called_at' => 'datetime'];

    public function restaurant()
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
