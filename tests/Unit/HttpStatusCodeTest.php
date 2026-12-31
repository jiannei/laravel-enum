<?php

use Jiannei\Enum\Laravel\Enums\HttpStatusCode;

test('HTTP statuses are ordered native integer cases', function () {
    expect(HttpStatusCode::cases())->toHaveCount(63)
        ->and(HttpStatusCode::names())->each->toStartWith('HTTP_');
    expect(HttpStatusCode::values())->toBe(collect(HttpStatusCode::values())->sort()->values()->all());
});

test('HTTP statuses resolve by code and name with readable labels', function () {
    expect(HttpStatusCode::tryFromInput('200'))->toBe(HttpStatusCode::HTTP_OK)
        ->and(HttpStatusCode::fromName('HTTP_NO_CONTENT')->value)->toBe(204)
        ->and(HttpStatusCode::fromInput(404))->toBe(HttpStatusCode::HTTP_NOT_FOUND)
        ->and(HttpStatusCode::from(404)->label())->toBe('Http Not Found')
        ->and(HttpStatusCode::from(500)->name)->toBe('HTTP_INTERNAL_SERVER_ERROR')
        ->and(HttpStatusCode::tryFromInput(999))->toBeNull();
});
