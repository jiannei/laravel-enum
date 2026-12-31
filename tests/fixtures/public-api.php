<?php

return [
    'static InteractsWithEnums::fromName(string $name): self',
    'static InteractsWithEnums::tryFromName(string $name): ?self',
    'static InteractsWithEnums::fromInput(mixed $input): self',
    'static InteractsWithEnums::tryFromInput(mixed $input): ?self',
    'static InteractsWithEnums::names(): array',
    'static InteractsWithEnums::values(): array',
    'static InteractsWithEnums::collect(): Illuminate\Support\Collection',
    'static InteractsWithEnums::options(): array',
    'static InteractsWithEnums::labels(): array',
    'InteractsWithEnums::label(): string',
    'InteractsWithEnums::toOption(): array',

    'ComparesCases::is(mixed $other): bool',
    'ComparesCases::isNot(mixed $other): bool',
    'ComparesCases::in(iterable $cases): bool',
    'ComparesCases::notIn(iterable $cases): bool',

    'NavigatesCases::isFirst(): bool',
    'NavigatesCases::isLast(): bool',
    'NavigatesCases::next(): ?self',
    'NavigatesCases::previous(): ?self',
];
