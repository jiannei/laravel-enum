<?php

namespace Jiannei\Enum\Laravel\Concerns;

use Illuminate\Contracts\Translation\Translator as TranslatorContract;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Str;
use Illuminate\Translation\Translator;

/** @phpstan-require-implements \BackedEnum */
trait HasLabels
{
    public function label(): string
    {
        $app = Facade::getFacadeApplication();
        $translator = $app?->bound('translator') ? $app->get('translator') : null;

        if (! $translator instanceof TranslatorContract) {
            return $this->defaultLabel();
        }

        $key = $this->translationKey();
        if ($translator instanceof Translator && ! $translator->has($key)) {
            return $this->defaultLabel();
        }

        $label = $translator->get($key);
        if ($label === $key) {
            // Laravel returns the key for JSON strings '0' and ''. The cached JSON group retains both.
            $json = $translator instanceof Translator ? $translator->get('*', [], null, false) : null;
            $label = is_array($json) ? ($json[$key] ?? null) : null;
        }

        return is_string($label) ? $label : $this->defaultLabel();
    }

    protected function translationKey(): string
    {
        return 'enums.'.self::class.'.'.$this->name;
    }

    protected function defaultLabel(): string
    {
        return Str::upper($this->name) === $this->name
            ? Str::title(str_replace('_', ' ', $this->name))
            : Str::headline($this->name);
    }

    /** @return array{value: value-of<self>, label: string} */
    public function toOption(): array
    {
        return ['value' => $this->value, 'label' => $this->label()];
    }

    /** @return list<array{value: value-of<self>, label: string}> */
    public static function options(): array
    {
        return array_map(static fn (self $case) => $case->toOption(), self::cases());
    }

    /** @return array<int|string, string> */
    public static function labels(): array
    {
        return Arr::mapWithKeys(self::cases(), static fn (self $case) => [$case->value => $case->label()]);
    }
}
