<?php

namespace Jiannei\Enum\Laravel\Tests\Enums;

use Jiannei\Enum\Laravel\Concerns\InteractsWithEnums;

enum IntegerBoundary: int
{
    use InteractsWithEnums;

    case MIN = \PHP_INT_MIN;
    case NEGATIVE = -2;
    case ZERO = 0;
    case POSITIVE = 2;
    case MAX = \PHP_INT_MAX;
}
