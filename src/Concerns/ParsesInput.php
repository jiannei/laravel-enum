<?php

namespace Jiannei\Enum\Laravel\Concerns;

use ReflectionEnum;
use ValueError;

/** @phpstan-require-implements \BackedEnum */
trait ParsesInput
{
    public static function tryFromInput(mixed $input): ?self
    {
        // A scalar type hint would let weak callers coerce false to 0 before this check.
        if (! is_int($input) && ! is_string($input)) {
            return null;
        }

        static $stringBacked = (new ReflectionEnum(self::class))->getBackingType()?->getName() === 'string';

        if ($stringBacked) {
            return self::tryFrom((string) $input);
        }

        if (is_int($input)) {
            return self::tryFrom($input);
        }

        if (! preg_match('/\A\s*(-?)([0-9]+)\s*\z/', $input, $matches)) {
            return null;
        }

        // FILTER_VALIDATE_INT rejects leading zeros and checks the platform's integer range.
        $digits = ltrim($matches[2], '0') ?: '0';
        $value = filter_var($matches[1].$digits, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE);

        return $value === null ? null : self::tryFrom($value);
    }

    /** @throws ValueError */
    public static function fromInput(mixed $input): self
    {
        return self::tryFromInput($input)
            ?? throw new ValueError('Invalid input for enum '.self::class);
    }
}
