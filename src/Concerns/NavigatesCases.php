<?php

/*
 * This file is part of the Jiannei/laravel-enum.
 *
 * (c) Jiannei <jiannei@sinan.fun>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Jiannei\Enum\Laravel\Concerns;

/** @phpstan-require-implements \UnitEnum */
trait NavigatesCases
{
    public function isFirst(): bool
    {
        return self::cases()[0] === $this;
    }

    public function isLast(): bool
    {
        $cases = self::cases();

        return $cases[array_key_last($cases)] === $this;
    }

    public function next(): ?self
    {
        return $this->adjacent(1);
    }

    public function previous(): ?self
    {
        return $this->adjacent(-1);
    }

    private function adjacent(int $offset): ?self
    {
        $cases = self::cases();
        $position = array_search($this, $cases, true);

        return $position === false ? null : ($cases[$position + $offset] ?? null);
    }
}
