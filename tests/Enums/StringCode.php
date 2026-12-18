<?php

namespace Jiannei\Enum\Laravel\Tests\Enums;

use Jiannei\Enum\Laravel\Support\Traits\EnumEnhance;

enum StringCode: string
{
    use EnumEnhance;

    case A = 'B';
    case B = 'C';
    case ZERO = '0';
    case NUMBER = '123';
    case PADDED = '0123';
}
