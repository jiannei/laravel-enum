<?php

namespace Jiannei\Enum\Laravel\Tests\Enums;

use Jiannei\Enum\Laravel\Concerns\ComparesCases;
use Jiannei\Enum\Laravel\Concerns\InteractsWithEnums;
use Jiannei\Enum\Laravel\Concerns\NavigatesCases;

enum StringCode: string
{
    use ComparesCases;
    use InteractsWithEnums;
    use NavigatesCases;

    case A = 'B';
    case B = 'C';
    case ZERO = '0';
    case NUMBER = '123';
    case PADDED = '0123';
}
