<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Wave = 'wave';
    case OrangeMoney = 'orange_money';
    case Mtn = 'mtn_momo';
    case Moov = 'moov_money';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Espèces',
            self::Wave => 'Wave',
            self::OrangeMoney => 'Orange Money',
            self::Mtn => 'MTN MoMo',
            self::Moov => 'Moov Money',
        };
    }
}
