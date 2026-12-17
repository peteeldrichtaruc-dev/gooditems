<?php

namespace App\Enums;

use App\Support\OnlinePaymentMethods;

enum PaymentMethod: string
{
    case CashOnDelivery = 'cod';
    case Online = 'online';

    public function label(): string
    {
        return match ($this) {
            self::CashOnDelivery => 'Cash on Delivery',
            self::Online => OnlinePaymentMethods::summary(),
        };
    }
}
