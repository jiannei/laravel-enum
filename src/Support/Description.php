<?php

/*
 * This file is part of the Jiannei/laravel-enum.
 *
 * (c) Jiannei <jiannei@sinan.fun>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Jiannei\Enum\Laravel\Support;

use BackedEnum;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Translation\Translator as LaravelTranslator;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionUnionType;
use Throwable;

/**
 * Resolves the description of an enum case.
 *
 * The module owns the translation key convention, the fallback label and the
 * rule that only string translations are accepted. The translator is passed
 * in; only fromContainer() knows about the application container.
 */
final class Description
{
    public function __construct(private readonly ?Translator $translator = null) {}

    /**
     * Resolve the translator when the Laravel application helper is available.
     */
    public static function fromContainer(): self
    {
        if (! function_exists('app')) {
            return new self;
        }

        try {
            $translator = app('translator');
        } catch (Throwable) {
            return new self;
        }

        return new self($translator instanceof Translator ? $translator : null);
    }

    public function describe(BackedEnum $case, string $localizationGroup = 'enums'): string
    {
        $translator = $this->translator;
        if ($translator === null) {
            return $this->fallbackLabel($case);
        }

        $key = $this->keyFor($case, $localizationGroup);

        // The contract does not define has(). Cache only the signature check for decorators.
        static $supportsHas = [];
        $canCheck = $translator instanceof LaravelTranslator
            || (method_exists($translator, 'has')
                && ($supportsHas[$translator::class] ??= self::supportsKeyCheck($translator)));

        if ($canCheck && ! $translator->has($key)) {
            return $this->fallbackLabel($case);
        }

        $translation = $translator->get($key);

        if (! is_string($translation) || (! $canCheck && $translation === $key)) {
            return $this->fallbackLabel($case);
        }

        return $translation;
    }

    private static function supportsKeyCheck(Translator $translator): bool
    {
        $method = new ReflectionMethod($translator, 'has');
        $key = $method->getParameters()[0] ?? null;
        if (! $method->isPublic() || $method->getNumberOfRequiredParameters() > 1 || $key === null) {
            return false;
        }

        $type = $key->getType();
        if ($type === null) {
            return true;
        }

        foreach ($type instanceof ReflectionUnionType ? $type->getTypes() : [$type] as $member) {
            if ($member instanceof ReflectionNamedType && in_array($member->getName(), ['string', 'mixed'], true)) {
                return true;
            }
        }

        return false;
    }

    private function keyFor(BackedEnum $case, string $localizationGroup): string
    {
        return $localizationGroup.'.'.$case::class.'.'.$case->name;
    }

    /**
     * Fallback label generated from the enum case name.
     */
    private function fallbackLabel(BackedEnum $case): string
    {
        return mb_strtolower(str_replace('_', ' ', $case->name));
    }
}
