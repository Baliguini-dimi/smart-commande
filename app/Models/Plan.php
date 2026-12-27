<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    public const YEAR = 12;

    /** A full year is paid ten months. */
    private const MONTHS_PAID_PER_YEAR = 10;

    protected $fillable = ['name', 'price_monthly', 'max_tables', 'max_menus', 'features', 'is_active'];

    protected $casts = ['features' => 'array', 'is_active' => 'boolean'];

    public function priceFor(int $months): int
    {
        return $this->price_monthly * ($months === self::YEAR ? self::MONTHS_PAID_PER_YEAR : $months);
    }

    /** The second plan by price, or the only one. */
    public static function forTrial(): ?self
    {
        $plans = self::where('is_active', true)->orderBy('price_monthly')->take(2)->get();

        return $plans->last();
    }

    public function restaurants()
    {
        return $this->hasMany(Restaurant::class);
    }
}
