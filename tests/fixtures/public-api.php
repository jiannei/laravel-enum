<?php

return [
    'Description::__construct(?Illuminate\Contracts\Translation\Translator $translator = NULL)',
    'Description::describe(BackedEnum $case, string $localizationGroup = \'enums\'): string',
    'static Description::fromContainer(): self',

    'EnumEnhance::name(): string',
    'EnumEnhance::value(): int|string',
    'EnumEnhance::description(string $localizationGroup = \'enums\'): string',
    'EnumEnhance::is(BackedEnum $enum): bool',
    'EnumEnhance::isNot(BackedEnum $enum): bool',
    'EnumEnhance::isAny(BackedEnum ...$enums): bool',
    'EnumEnhance::isFirst(): bool',
    'EnumEnhance::isLast(): bool',
    'EnumEnhance::next(): ?static',
    'EnumEnhance::previous(): ?static',

    'static EnumEnhance::names(): array',
    'static EnumEnhance::values(): array',
    'static EnumEnhance::hasName(string $name): bool',
    'static EnumEnhance::hasValue(int|string $value): bool',
    'static EnumEnhance::fromName(string $name): static',
    'static EnumEnhance::fromValue(int|string $value): static',
    'static EnumEnhance::guess(int|string $key): static',
    'static EnumEnhance::toArray(string $localizationGroup = \'enums\'): array',
    'static EnumEnhance::toSelectArray(string $localizationGroup = \'enums\'): array',
    'static EnumEnhance::random(): static',
    'static EnumEnhance::count(): int',
];
