<?php

namespace Jiannei\Enum\Laravel\Concerns;

/** @phpstan-require-implements \UnitEnum */
trait ComparesCases
{
    public function is(mixed $other): bool
    {
        return $this === $other;
    }

    public function isNot(mixed $other): bool
    {
        return ! $this->is($other);
    }

    /** @param iterable<mixed> $cases */
    public function in(iterable $cases): bool
    {
        foreach ($cases as $case) {
            if ($this->is($case)) {
                return true;
            }
        }

        return false;
    }

    /** @param iterable<mixed> $cases */
    public function notIn(iterable $cases): bool
    {
        return ! $this->in($cases);
    }
}
