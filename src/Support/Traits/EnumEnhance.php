<?php

/*
 * This file is part of the Jiannei/laravel-enum.
 *
 * (c) Jiannei <jiannei@sinan.fun>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Jiannei\Enum\Laravel\Support\Traits;

use BackedEnum;
use Jiannei\Enum\Laravel\Support\Attributes\UsesDefaultDescription;
use Jiannei\Enum\Laravel\Support\Description;
use ReflectionEnum;
use ReflectionMethod;
use ValueError;

/**
 * @phpstan-require-implements BackedEnum
 */
trait EnumEnhance
{
    public function name(): string
    {
        return $this->name;
    }

    public function value(): int|string
    {
        return $this->value;
    }

    #[UsesDefaultDescription]
    public function description(string $localizationGroup = 'enums'): string
    {
        return Description::fromContainer()->describe($this, $localizationGroup);
    }

    public function is(BackedEnum $enum): bool
    {
        return $this === $enum;
    }

    public function isNot(BackedEnum $enum): bool
    {
        return ! $this->is($enum);
    }

    /**
     * Check if this enum is any of the given enums
     */
    public function isAny(BackedEnum ...$enums): bool
    {
        return in_array($this, $enums, true);
    }

    /**
     * @return array<string>
     */
    public static function names(): array
    {
        return array_column(static::cases(), 'name');
    }

    /**
     * @return array<int|string>
     */
    public static function values(): array
    {
        return array_column(static::cases(), 'value');
    }

    public static function hasName(string $name): bool
    {
        return static::caseByName($name) !== null;
    }

    public static function hasValue(int|string $value): bool
    {
        return static::caseByValue($value) !== null;
    }

    /**
     * @throws ValueError
     */
    public static function fromName(string $name): static
    {
        return static::caseByName($name) ?? throw static::invalidLookup('name', $name, 'names', static::names());
    }

    /**
     * @throws ValueError
     */
    public static function fromValue(int|string $value): static
    {
        return static::caseByValue($value) ?? throw static::invalidLookup('backing value', (string) $value, 'backing values', static::values());
    }

    /**
     * @throws ValueError
     */
    public static function guess(int|string $key): static
    {
        return static::caseByName((string) $key)
            ?? static::caseByValue($key)
            ?? throw static::invalidLookup(
                'name or backing value',
                (string) $key,
                'names or backing values',
                array_values(array_unique([...static::names(), ...static::values()])),
            );
    }

    private static function caseByName(string $name): ?static
    {
        static $byName;
        $byName ??= array_column(static::cases(), null, 'name');

        return $byName[$name] ?? null;
    }

    private static function caseByValue(int|string $value): ?static
    {
        $value = static::normalizeBackingValue($value);

        return $value === null ? null : static::tryFrom($value);
    }

    private static function normalizeBackingValue(int|string $value): int|string|null
    {
        static $isString;
        $isString ??= (new ReflectionEnum(static::class))->getBackingType()?->getName() === 'string';

        if ($isString) {
            return (string) $value;
        }

        if (is_int($value)) {
            return $value;
        }

        if (preg_match('/^\s*(-?)(\d+)\s*$/', $value, $matches) !== 1) {
            return null;
        }

        $digits = ltrim($matches[2], '0');
        if ($digits === '') {
            return 0;
        }

        // Compare magnitudes before casting, since overflowing strings saturate at the limits.
        $limit = $matches[1] === '-' ? substr((string) PHP_INT_MIN, 1) : (string) PHP_INT_MAX;
        $length = strlen($digits);
        if ($length > strlen($limit) || ($length === strlen($limit) && strcmp($digits, $limit) > 0)) {
            return null;
        }

        return (int) ($matches[1].$digits);
    }

    /**
     * @param  array<int, int|string>  $valid
     */
    private static function invalidLookup(string $kind, string $input, string $validLabel, array $valid): ValueError
    {
        return new ValueError(sprintf(
            'Invalid enum %s "%s" for %s. Valid %s are: %s',
            $kind,
            $input,
            static::class,
            $validLabel,
            implode(', ', $valid),
        ));
    }

    private static function positionOf(BackedEnum $case): ?int
    {
        foreach (static::cases() as $index => $candidate) {
            if ($candidate === $case) {
                return $index;
            }
        }

        return null;
    }

    /**
     * @return array<array{name: string, value: int|string, description: string}>
     */
    public static function toArray(string $localizationGroup = 'enums'): array
    {
        $enum = static::class;
        $cases = $enum::cases();
        if ($cases === []) {
            return [];
        }

        // An override does not inherit the marker. Cache only that decision, never the translator.
        static $usesDefault;
        $usesDefault ??= (new ReflectionMethod($enum, 'description'))
            ->getAttributes(UsesDefaultDescription::class) !== [];
        $resolver = $usesDefault ? Description::fromContainer() : null;

        $items = [];
        foreach ($cases as $item) {
            $items[] = [
                'name' => $item->name,
                'value' => $item->value,
                'description' => $resolver?->describe($item, $localizationGroup)
                    ?? $item->description($localizationGroup),
            ];
        }

        return $items;
    }

    /**
     * @return array<int|string, string>
     */
    public static function toSelectArray(string $localizationGroup = 'enums'): array
    {
        return array_reduce(static::toArray($localizationGroup), function (array $carry, array $item): array {
            $carry[$item['value']] = $item['description'];

            return $carry;
        }, []);
    }

    /**
     * Get a random enum case
     *
     * @throws ValueError
     */
    public static function random(): static
    {
        $enum = static::class;
        $cases = $enum::cases();

        if ($cases === []) {
            throw new ValueError('Cannot pick a random case from an empty enum '.static::class);
        }

        return $cases[array_rand($cases)];
    }

    /**
     * Get the count of enum cases
     */
    public static function count(): int
    {
        return count(static::cases());
    }

    /**
     * Check if this is the first enum case
     */
    public function isFirst(): bool
    {
        return static::positionOf($this) === 0;
    }

    /**
     * Check if this is the last enum case
     */
    public function isLast(): bool
    {
        $position = static::positionOf($this);

        return $position !== null && $position === count(static::cases()) - 1;
    }

    /**
     * Get the next enum case
     */
    public function next(): ?static
    {
        $position = static::positionOf($this);

        return $position === null ? null : (static::cases()[$position + 1] ?? null);
    }

    /**
     * Get the previous enum case
     */
    public function previous(): ?static
    {
        $position = static::positionOf($this);

        return $position === null || $position === 0 ? null : (static::cases()[$position - 1] ?? null);
    }
}
