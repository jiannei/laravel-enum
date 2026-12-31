<?php

use Jiannei\Enum\Laravel\Concerns\ParsesInput;
use Jiannei\Enum\Laravel\Tests\Enums\EmptyEnum;

enum EmptyStringEnum: string
{
    use ParsesInput;
}

test('an empty enum exposes empty lists, labels and collection', function () {
    expect(EmptyEnum::names())->toBe([])
        ->and(EmptyEnum::values())->toBe([])
        ->and(EmptyEnum::options())->toBe([])
        ->and(EmptyEnum::labels())->toBe([])
        ->and(EmptyEnum::collect()->all())->toBe([]);
});

test('an empty enum has no matching name', function () {
    expect(EmptyEnum::tryFromName('ANY'))->toBeNull()
        ->and(fn () => EmptyEnum::fromName('ANY'))->toThrow(ValueError::class);
});

test('empty integer and string enums reject input without needing a first case', function (string $enum) {
    expect($enum::tryFromInput('0'))->toBeNull()
        ->and($enum::tryFromInput(0))->toBeNull()
        ->and(fn () => $enum::fromInput(0))->toThrow(ValueError::class);
})->with([EmptyEnum::class, EmptyStringEnum::class]);
