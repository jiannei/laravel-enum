# laravel-enum

[中文文档](README.md)

## Installation

Requires PHP `^8.3` with `ext-filter` enabled and Laravel 12 or 13.

This guide covers the **5.0 development version**. The API is not yet stable, and the examples use features not included in the `v5.0.0` release.

Run this command from your Laravel application root:

```shell
composer require "jiannei/laravel-enum:dev-main"
```

## Configuration

No service provider registration or configuration publishing is required. Define a native `int` or `string` backed enum in `app/Enums/UserType.php`:

```php
<?php

namespace App\Enums;

use Jiannei\Enum\Laravel\Concerns\InteractsWithEnums;

enum UserType: int
{
    use InteractsWithEnums;

    case Admin = 1;
    case ReadOnly = 2;
}
```

**Optional: configure English labels.** Set `APP_LOCALE=en` in `.env` and create `lang/en/enums.php`:

```php
<?php

return [
    App\Enums\UserType::class => [
        'Admin' => 'Administrator',
        'ReadOnly' => 'Read-only user',
    ],
];
```

Without a translation, `ReadOnly` defaults to `Read Only`. You can also override `label()` on the enum to supply your own labels.

## Usage

```php
use App\Enums\UserType;

UserType::names();               // ['Admin', 'ReadOnly']
UserType::values();              // [1, 2]
UserType::collect()->first();    // UserType::Admin

UserType::fromName('Admin');     // UserType::Admin
UserType::tryFromName('admin');  // null
UserType::fromInput(' 01 ');     // UserType::Admin
UserType::tryFromInput('1e0');   // null

UserType::Admin->label();        // 'Administrator'
UserType::Admin->toOption();     // ['value' => 1, 'label' => 'Administrator']
UserType::labels();              // [1 => 'Administrator', 2 => 'Read-only user']
```

`fromName()` matches case names exactly, including case. `fromInput()` matches backing values only and accepts integers or strings. Both throw `ValueError` on a miss. Use `tryFromName()` or `tryFromInput()` to get `null` instead.

- `int` enums allow surrounding whitespace, a minus sign and leading zeros. They reject `'+1'`, `'1.0'`, `'1e0'` and values outside PHP's integer range.
- `string` enums match strings exactly. The integer `1` becomes `'1'` and does not match `'01'`.

`InteractsWithEnums` combines `HasCases`, `ParsesInput` and `HasLabels`. You can also use them individually. For comparisons or navigation, add `ComparesCases` (`is()`, `in()`) or `NavigatesCases` (`next()`, `previous()`) from the same namespace.

## Examples

**API: return a list of options or a single option**

Add these routes to `routes/web.php`:

```php
use App\Enums\UserType;
use Illuminate\Support\Facades\Route;
use Jiannei\Enum\Laravel\Enums\HttpStatusCode;

Route::get('/user-types', fn () => UserType::options());

Route::get('/user-types/{value}', function (string $value) {
    $type = UserType::tryFromInput($value);
    abort_if($type === null, HttpStatusCode::HTTP_NOT_FOUND->value);

    return $type->toOption();
});
```

`GET /user-types` returns the list below. `GET /user-types/01` returns the first item, and `GET /user-types/Admin` returns `404`.

```json
[
    {"value": 1, "label": "Administrator"},
    {"value": 2, "label": "Read-only user"}
]
```

**Blade: populate a select field**

```blade
<select name="type">
    @foreach (\App\Enums\UserType::labels() as $value => $label)
        <option value="{{ $value }}">{{ $label }}</option>
    @endforeach
</select>
```
