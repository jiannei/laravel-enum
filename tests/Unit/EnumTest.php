<?php

/*
 * This file is part of the Jiannei/laravel-enum.
 *
 * (c) Jiannei <jiannei@sinan.fun>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

use Illuminate\Support\Collection;
use Jiannei\Enum\Laravel\Concerns\HasCases;
use Jiannei\Enum\Laravel\Tests\Enums\IntegerBoundary;
use Jiannei\Enum\Laravel\Tests\Enums\StringCode;
use Jiannei\Enum\Laravel\Tests\Enums\TestEnum;
use Jiannei\Enum\Laravel\Tests\Enums\UserType;

enum CaseCatalog: string
{
    use HasCases;

    case ReadOnly = 'reader';
    case Owner = 'owner';

    public const DEFAULT = self::ReadOnly;
}

test('case lists and collections follow declaration order', function (string $enum, array $names, array $values) {
    expect($enum::names())->toBe($names)
        ->and($enum::values())->toBe($values)
        ->and($enum::collect())->toBeInstanceOf(Collection::class)
        ->and($enum::collect()->all())->toBe($enum::cases());

    foreach ($enum::cases() as $index => $case) {
        expect($enum::fromName($names[$index]))->toBe($case)
            ->and($enum::tryFromName($names[$index]))->toBe($case)
            ->and($enum::from($values[$index]))->toBe($case)
            ->and(json_encode($case))->toBe(json_encode($values[$index]));
    }
})->with([
    'integer' => [UserType::class, ['ADMINISTRATOR', 'MODERATOR', 'SUBSCRIBER'], [0, 1, 2]],
    'string' => [TestEnum::class, ['TEST_CASE', 'ANOTHER_CASE'], ['test', 'another']],
    'HasCases alone' => [CaseCatalog::class, ['ReadOnly', 'Owner'], ['reader', 'owner']],
]);

test('only exact case names are accepted, not aliases or backing values', function (string $name) {
    expect(CaseCatalog::tryFromName($name))->toBeNull()
        ->and(fn () => CaseCatalog::fromName($name))->toThrow(ValueError::class, $name);
})->with(['readonly', 'ReadOnly ', 'reader', 'DEFAULT']);

test('comparison and navigation are opt-in and individual traits work independently', function () {
    expect(method_exists(UserType::class, 'is'))->toBeFalse()
        ->and(method_exists(UserType::class, 'next'))->toBeFalse()
        ->and(method_exists(CaseCatalog::class, 'label'))->toBeFalse()
        ->and(method_exists(CaseCatalog::class, 'fromInput'))->toBeFalse();
});

test('comparisons and iterable membership require the same case instance', function () {
    $zero = StringCode::ZERO;
    $others = [StringCode::NUMBER, IntegerBoundary::ZERO, '0', 'ZERO', 0, false, null];

    expect($zero->is(StringCode::from('0')))->toBeTrue()
        ->and($zero->isNot($zero))->toBeFalse()
        ->and($zero->in(StringCode::collect()))->toBeTrue()
        ->and($zero->notIn(new ArrayIterator([StringCode::A, $zero])))->toBeFalse()
        ->and($zero->in($others))->toBeFalse()
        ->and($zero->notIn($others))->toBeTrue()
        ->and($zero->in([]))->toBeFalse()
        ->and($zero->notIn([]))->toBeTrue();

    foreach ($others as $other) {
        expect($zero->is($other))->toBeFalse()
            ->and($zero->isNot($other))->toBeTrue();
    }
});

test('navigation follows declaration order and stops at both ends', function () {
    $cases = StringCode::cases();

    foreach ($cases as $index => $case) {
        expect($case->isFirst())->toBe($index === 0)
            ->and($case->isLast())->toBe($index === array_key_last($cases))
            ->and($case->previous())->toBe($cases[$index - 1] ?? null)
            ->and($case->next())->toBe($cases[$index + 1] ?? null);
    }
});
