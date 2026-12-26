<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Served = 'served';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Reçue',
            self::Preparing => 'En préparation',
            self::Ready => 'Prête',
            self::Served => 'Servie',
            self::Cancelled => 'Annulée',
        };
    }

    /** Orders only move forward. Cancelling has its own rules, see OrderService. */
    public function canBecome(self $next): bool
    {
        $steps = [self::Pending, self::Preparing, self::Ready, self::Served];
        $from = array_search($this, $steps, true);
        $to = array_search($next, $steps, true);

        return $from !== false && $to !== false && $to > $from;
    }

    /** @return array<int, string> */
    public static function open(): array
    {
        return [self::Pending->value, self::Preparing->value, self::Ready->value];
    }
}
