<?php

namespace Jiannei\Enum\Laravel\Tests\Enums;

use Jiannei\Enum\Laravel\Concerns\HasLabels;

enum PaymentStatus: string
{
    use HasLabels;

    case PAID = 'paid';

    protected function translationKey(): string
    {
        return 'orders.payment.'.$this->value;
    }

    protected function defaultLabel(): string
    {
        return 'Payment received';
    }
}
