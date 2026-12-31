<?php

use Jiannei\Enum\Laravel\Concerns\ParsesInput;
use Jiannei\Enum\Laravel\Tests\Enums\IntegerBoundary;
use Jiannei\Enum\Laravel\Tests\Enums\StringCode;
use Jiannei\Enum\Laravel\Tests\Enums\UserType;

enum InputCode: string
{
    use ParsesInput;

    case Blank = '';
    case Spaced = ' 2 ';
    case Scientific = '2e0';
}

test('integer inputs normalize signed digits within platform limits', function (int|string $input, IntegerBoundary $expected) {
    expect(IntegerBoundary::tryFromInput($input))->toBe($expected)
        ->and(IntegerBoundary::fromInput($input))->toBe($expected);
})->with([
    'minimum' => [PHP_INT_MIN, IntegerBoundary::MIN],
    'maximum' => [PHP_INT_MAX, IntegerBoundary::MAX],
    'minimum string' => [(string) PHP_INT_MIN, IntegerBoundary::MIN],
    'maximum string' => [(string) PHP_INT_MAX, IntegerBoundary::MAX],
    'padded minimum' => ['-00'.substr((string) PHP_INT_MIN, 1), IntegerBoundary::MIN],
    'padded maximum' => ['00'.PHP_INT_MAX, IntegerBoundary::MAX],
    'zero' => [0, IntegerBoundary::ZERO],
    'negative zero' => ['-000', IntegerBoundary::ZERO],
    'negative with spaces' => [' -02 ', IntegerBoundary::NEGATIVE],
    'positive with spaces' => ["\t2\n", IntegerBoundary::POSITIVE],
    'many leading zeros' => [str_repeat('0', 1000).'2', IntegerBoundary::POSITIVE],
]);

test('invalid integer inputs never resolve to the nearest case', function (mixed $input) {
    expect(IntegerBoundary::tryFromInput($input))->toBeNull()
        ->and(fn () => IntegerBoundary::fromInput($input))->toThrow(ValueError::class, IntegerBoundary::class);
})->with([
    'max plus one' => [substr((string) PHP_INT_MIN, 1)],
    'min minus one' => [substr((string) PHP_INT_MIN, 0, -1).'9'],
    'positive overflow' => [PHP_INT_MAX.'0'],
    'negative overflow' => [PHP_INT_MIN.'0'],
    'many digits' => [str_repeat('9', 1000)],
    'plus sign' => ['+2'],
    'decimal' => ['2.0'],
    'fraction' => ['2.5'],
    'exponent' => ['2e0'],
    'empty' => [''],
    'spaces' => ['   '],
    'negative sign' => ['-'],
    'embedded zero byte' => ["2\0"],
    'letters' => ['abc'],
    'case name' => ['POSITIVE'],
    'unknown value' => [999],
]);

test('weak callers cannot coerce unsupported inputs to valid codes', function (string $enum, mixed $input) {
    expect($enum::tryFromInput($input))->toBeNull()
        ->and(fn () => $enum::fromInput($input))->toThrow(ValueError::class);
})->with([UserType::class, StringCode::class])->with([
    'false' => [false],
    'true' => [true],
    'null' => [null],
    'float' => [0.0],
    'array' => [[0]],
    'object' => [new stdClass],
    'integer case' => [UserType::ADMINISTRATOR],
    'string case' => [StringCode::ZERO],
]);

test('string inputs preserve spelling and never fall back to name matching', function () {
    expect(StringCode::fromName('B'))->toBe(StringCode::B)
        ->and(StringCode::fromInput('B'))->toBe(StringCode::A)
        ->and(StringCode::tryFromInput('A'))->toBeNull()
        ->and(StringCode::fromInput(123))->toBe(StringCode::NUMBER)
        ->and(StringCode::fromInput('0123'))->toBe(StringCode::PADDED)
        ->and(StringCode::tryFromInput(' 123 '))->toBeNull()
        ->and(StringCode::tryFromInput('00123'))->toBeNull()
        ->and(StringCode::tryFromInput(123.0))->toBeNull();
});

test('ParsesInput alone does not normalize string-backed values', function () {
    expect(InputCode::fromInput(''))->toBe(InputCode::Blank)
        ->and(InputCode::fromInput(' 2 '))->toBe(InputCode::Spaced)
        ->and(InputCode::fromInput('2e0'))->toBe(InputCode::Scientific)
        ->and(InputCode::tryFromInput(2))->toBeNull();
});

test('name and backing type caches stay isolated across enums', function () {
    foreach ([IntegerBoundary::class, StringCode::class, IntegerBoundary::class] as $enum) {
        $zero = $enum::fromName('ZERO');

        expect($zero)->toBeInstanceOf($enum)
            ->and($enum::tryFromName('zero'))->toBeNull()
            ->and($enum::fromInput(0))->toBe($zero)
            ->and($enum::fromInput('0'))->toBe($zero)
            ->and($enum::tryFromInput('00'))->toBe($enum === IntegerBoundary::class ? $zero : null);
    }
});
