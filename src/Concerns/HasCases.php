<?php

namespace Jiannei\Enum\Laravel\Concerns;

use Illuminate\Support\Collection;
use ValueError;

/** @phpstan-require-implements \BackedEnum */
trait HasCases
{
    /** @return list<string> */
    public static function names(): array
    {
        return array_column(self::cases(), 'name');
    }

    /** @return list<value-of<self>> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return Collection<int, self>
     *
     * @phpstan-return Collection<int, covariant self>
     */
    public static function collect(): Collection
    {
        return collect(self::cases());
    }

    public static function tryFromName(string $name): ?self
    {
        static $cases = array_column(self::cases(), null, 'name');

        return $cases[$name] ?? null;
    }

    /** @throws ValueError */
    public static function fromName(string $name): self
    {
        return self::tryFromName($name)
            ?? throw new ValueError(sprintf('"%s" is not a valid case name for enum %s', $name, self::class));
    }
}
