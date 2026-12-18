<h1 align="center"> laravel-enum </h1>

> Look up PHP enums by name or value, localize their descriptions, and convert them to arrays in Laravel.

[![Tests](https://github.com/jiannei/laravel-enum/actions/workflows/test.yml/badge.svg?branch=main)](https://github.com/jiannei/laravel-enum/actions/workflows/test.yml)
[![Coverage](https://github.com/jiannei/laravel-enum/actions/workflows/coverage.yml/badge.svg?branch=main)](https://github.com/jiannei/laravel-enum/actions/workflows/coverage.yml)
[![Laravel Pint](https://img.shields.io/badge/Laravel%20Pint-Enabled-brightgreen?style=flat&logo=laravel)](https://laravel.com/docs/pint)
[![Pest](https://img.shields.io/badge/Pest-Enabled-brightgreen?style=flat&logo=php)](https://pestphp.com)
[![Larastan](https://img.shields.io/badge/Larastan-Level%209-brightgreen?style=flat&logo=php)](https://github.com/larastan/larastan)
[![Latest Stable Version](https://poser.pugx.org/jiannei/laravel-enum/v)](https://packagist.org/packages/jiannei/laravel-enum) 
[![Total Downloads](https://poser.pugx.org/jiannei/laravel-enum/downloads)](https://packagist.org/packages/jiannei/laravel-enum)
[![Monthly Downloads](https://poser.pugx.org/jiannei/laravel-enum/d/monthly)](https://packagist.org/packages/jiannei/laravel-enum)
[![License](https://poser.pugx.org/jiannei/laravel-enum/license)](https://packagist.org/packages/jiannei/laravel-enum)

[中文文档](README.md) | English

## Introduction

`laravel-enum` is primarily used to extend enumeration usage in projects. Through proper enumeration definitions, it makes code more standardized, easier to read and maintain.

See the [PHP manual](https://www.php.net/manual/en/language.enumerations.php) for an introduction to enums.

Join the community discussion: [A More Elegant Way to Write APIs - Enumeration Usage](https://learnku.com/articles/53015)

## Features

- 🌍 **Multi-language Support**: Extends native BackedEnum with multi-language description support
- 🔧 **Instantiation Methods**: Provides various practical ways to instantiate enums (fromValue, fromName, guess, random)
- 📊 **Data Retrieval**: Convenient access to enum name, value, names, values, count and other information
- 🔍 **Comparison Methods**: Provides convenient comparison methods `is`, `isNot`, `isAny` for enum instance comparisons
- 🧭 **Navigation Features**: Supports enum position checking (isFirst, isLast) and navigation (next, previous)
- 📋 **Array Conversion**: Supports conversion to array formats, suitable for API responses and form options
- ⚠️ **Error Handling**: Provides detailed error messages with valid value hints

## Requirements

Version 5.x supports Laravel 13 only and requires PHP 8.3 or later within the 8.x series. CI tests PHP 8.3, 8.4, 8.5, and 8.6, with an additional run on PHP 8.3 using the lowest installable dependencies.

## Installation

The 5.x development build follows `main`. To try it in a test project, run the following command.

```shell
composer require "jiannei/laravel-enum:5.x-dev"
```

Laravel includes translation services. In a minimal installation, install `illuminate/translation` and bind `translator` in the container to enable localization.

## Usage

For more detailed usage examples, check the test cases: [https://github.com/Jiannei/laravel-enum/tree/main/tests](https://github.com/Jiannei/laravel-enum/tree/main/tests)

### Enum Definition

```php
<?php

namespace App\Enums;

use Jiannei\Enum\Laravel\Support\Traits\EnumEnhance;

enum UserType: int
{
    use EnumEnhance;

    case ADMINISTRATOR = 0;
    case MODERATOR = 1;
    case SUBSCRIBER = 2;
}
```

### Basic Usage

#### Getting Enum Names and Values

```php
// Get all defined enum names
$names = UserType::names(); // ['ADMINISTRATOR', 'MODERATOR', 'SUBSCRIBER']

// Get all defined enum values
$values = UserType::values(); // [0, 1, 2]

// Get enum count
$count = UserType::count(); // 3

// Get enum value
UserType::ADMINISTRATOR->value; // 0

// Get enum name
UserType::ADMINISTRATOR->name; // 'ADMINISTRATOR'
```

### Enum Validation

```php
// Check if the defined enum contains a specific "enum value"
UserType::hasValue(1); // true
UserType::hasValue(-1); // false

// Check if the defined enum contains a specific "enum name"
UserType::hasName('MODERATOR'); // true
UserType::hasName('ADMIN'); // false
UserType::hasName('moderator'); // false
UserType::fromValue(' 02 '); // UserType::SUBSCRIBER
UserType::hasValue('2e0'); // false
```

### Enum Instantiation

Names are case-sensitive. Integer-backed enums accept integers and decimal integer strings with optional surrounding whitespace, a minus sign and leading zeros. Decimal fractions, exponents, plus signs and out-of-range integer strings are rejected. String-backed enums convert integers to strings and match exactly, so `'0123'` and `'123'` remain distinct.

```php
// Instantiate by value
$admin = UserType::fromValue(0); // UserType::ADMINISTRATOR

// Instantiate by name
$admin = UserType::fromName('ADMINISTRATOR'); // UserType::ADMINISTRATOR

// Guess by name/value (automatically determines whether it's a name or value)
$admin = UserType::guess(0); // UserType::ADMINISTRATOR
$admin = UserType::guess('ADMINISTRATOR'); // UserType::ADMINISTRATOR

// Get random enum instance
$random = UserType::random(); // Randomly returns one of UserType::ADMINISTRATOR, UserType::MODERATOR, UserType::SUBSCRIBER
```

`guess()` checks names before values. Use `fromValue()` to resolve a value that also names a different case.

```php
enum Code: string
{
    use \Jiannei\Enum\Laravel\Support\Traits\EnumEnhance;

    case A = 'B';
    case B = 'C';
}

Code::guess('B');     // Code::B
Code::fromValue('B'); // Code::A
```

### Enum Comparison

```php
$admin = UserType::ADMINISTRATOR;

// Check if equal to another enum
$admin->is(UserType::SUBSCRIBER); // false
$admin->is(UserType::ADMINISTRATOR); // true

// Check if not equal to another enum
$admin->isNot(UserType::SUBSCRIBER); // true

// Check if matches any enum
$admin->isAny(UserType::ADMINISTRATOR, UserType::MODERATOR); // true
```

### Position and Navigation

```php
$admin = UserType::ADMINISTRATOR;
$moderator = UserType::MODERATOR;
$subscriber = UserType::SUBSCRIBER;

// Check if it's the first enum
$admin->isFirst(); // true
$moderator->isFirst(); // false

// Check if it's the last enum
$subscriber->isLast(); // true
$moderator->isLast(); // false

// Get next enum (returns null if it's the last one)
$admin->next(); // UserType::MODERATOR
$subscriber->next(); // null

// Get previous enum (returns null if it's the first one)
$moderator->previous(); // UserType::ADMINISTRATOR
$admin->previous(); // null
```

### Array Conversion

```php
// Convert to array with full information
$array = UserType::toArray();
/*
[
    ['name' => 'ADMINISTRATOR', 'value' => 0, 'description' => 'Administrator'],
    ['name' => 'MODERATOR', 'value' => 1, 'description' => 'Moderator'],
    ['name' => 'SUBSCRIBER', 'value' => 2, 'description' => 'Subscriber'],
]
*/

// Convert to select array (supports multi-language configuration)
$array = UserType::toSelectArray();
/*
[
    0 => 'Administrator',
    1 => 'Moderator',
    2 => 'Subscriber',
]
*/
```

### Multi-language Description

The package supports multi-language descriptions through Laravel's localization system.

#### Language File Configuration

Create language files in your Laravel application:

**lang/en/enums.php**
```php
<?php

use App\Enums\UserType;

return [
    UserType::class => [
        UserType::ADMINISTRATOR->name => 'Administrator',
        UserType::MODERATOR->name => 'Moderator',
        UserType::SUBSCRIBER->name => 'Subscriber',
    ],
];
```

**lang/zh_CN/enums.php**
```php
<?php

use App\Enums\UserType;

return [
    UserType::class => [
        UserType::ADMINISTRATOR->name => '管理员',
        UserType::MODERATOR->name => '主持人',
        UserType::SUBSCRIBER->name => '订阅用户',
    ],
];
```

#### Using Descriptions

```php
// Get description (default uses 'enums' localization group)
$description = UserType::ADMINISTRATOR->description(); // 'Administrator'

// Use custom localization group
$description = UserType::ADMINISTRATOR->description('custom_group');

// Convert to select array with descriptions
$array = UserType::toSelectArray(); // [0 => 'Administrator', 1 => 'Moderator', 2 => 'Subscriber']
```

The default key is `enums.{fully qualified enum class}.{case name}`. Without a translator, a matching key or a string result, the label falls back to the lowercased name with underscores replaced by spaces. For example, `IN_PROGRESS` becomes `in progress`. A contract-only translator returning the key itself also signals a missing translation.

You can define `description()` on the enum. Both `toArray()` and `toSelectArray()` pass the selected group to it.

```php
enum PaymentStatus: string
{
    use \Jiannei\Enum\Laravel\Support\Traits\EnumEnhance;

    case PAID = 'paid';

    public function description(string $localizationGroup = 'enums'): string
    {
        return $localizationGroup === 'short' ? 'OK' : 'Paid';
    }
}

PaymentStatus::PAID->description();         // 'Paid'
PaymentStatus::toArray()[0]['description']; // 'Paid'
PaymentStatus::toSelectArray('short');      // ['paid' => 'OK']
```

### Error Handling

On a miss, `hasName()` and `hasValue()` return `false`. The methods `fromName()`, `fromValue()` and `guess()` throw `ValueError` with the valid options.

```php
try {
    $type = UserType::fromValue(999);
} catch (\ValueError $error) {
    $type = null;
}
```

### Practical Application Examples

#### Form Request Validation

Laravel's `Rule::enum()` uses native `tryFrom()`, which may accept `'+2'` or `'2e0'`. When converting with `fromValue()`, check for an integer or string first, then validate with `hasValue()`. This accepts `'02'` as 2 and rejects booleans, floats and arrays before conversion.

```php
<?php

namespace App\Http\Requests;

use App\Enums\UserType;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class FilterUsersRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type' => [
                'bail',
                'required',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if ((! is_int($value) && ! is_string($value)) || ! UserType::hasValue($value)) {
                        $fail('Invalid user type.');
                    }
                },
            ],
        ];
    }
}
```

#### In Controllers

```php
<?php

namespace App\Http\Controllers;

use App\Enums\UserType;
use App\Http\Requests\FilterUsersRequest;

class UserController extends Controller
{
    public function index(FilterUsersRequest $request)
    {
        $userType = UserType::fromValue($request->validated()['type']);

        // Use enum for business logic
        if ($userType->is(UserType::ADMINISTRATOR)) {
            // Administrator logic
        }

        return response()->json([
            'user_types' => UserType::toSelectArray(),
            'current_type' => $userType->value,
        ]);
    }
}
```

#### In Models

```php
<?php

namespace App\Models;

use App\Enums\UserType;
use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    protected $casts = [
        'type' => UserType::class,
    ];

    public function isAdmin(): bool
    {
        return $this->type->is(UserType::ADMINISTRATOR);
    }

    public function canModerate(): bool
    {
        return $this->type->isAny(
            UserType::ADMINISTRATOR,
            UserType::MODERATOR,
        );
    }
}
```

### Laravel Integration

#### Enum Conversion and Validation

- [Retrieving Enum Input Values](https://laravel.com/docs/13.x/requests#retrieving-enum-input-values)
- [Enum Validation Rule](https://laravel.com/docs/13.x/validation#rule-enum)

#### Enum Casting in Models

- [Enum Casting](https://laravel.com/docs/13.x/eloquent-mutators#enum-casting)

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Enums\UserType;

class User extends Model
{
    protected $casts = [
        'type' => UserType::class,
    ];
}
```

## API Reference

See `src/Support/Traits/EnumEnhance.php` for the complete signatures, parameter types and behavior contract. The methods used most often:

| Method | Description |
|--------|-------------|
| `names()` / `values()` | All case names / backing values |
| `fromName($name)` / `fromValue($value)` | Resolve a case by name / value, throws `ValueError` |
| `guess($key)` | Resolve by name first, then by value |
| `random()` | A random case |
| `description($localizationGroup = 'enums')` | Localized description, falls back to a label derived from the case name |
| `is()` / `isAny()` | Compare cases |
| `toArray()` / `toSelectArray()` | Array / select options |

Navigation helpers (`isFirst()`, `isLast()`, `next()`, `previous()`) and the `Description` signatures live in the same source files.

## Testing

```bash
composer install
composer test
php scripts/benchmark.php
```

## Security

If you discover any security related issues, please email jiannei@sinan.fun instead of using the issue tracker.

## Credits

- [jiannei](https://github.com/jiannei)
- [All Contributors](https://github.com/Jiannei/laravel-enum/graphs/contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE) for more information.