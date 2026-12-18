<?php

namespace Jiannei\Enum\Laravel\Tests\Enums;

use Jiannei\Enum\Laravel\Support\Traits\EnumEnhance;

enum PaymentStatus: string
{
    use EnumEnhance;

    case PAID = 'paid';

    public function description(string $localizationGroup = 'enums'): string
    {
        return $localizationGroup === 'enums' ? '已支付' : 'Paid';
    }
}
