<h1 align="center">laravel-enum</h1>

> 在 Laravel 中按名称或值查找 PHP 枚举成员，用同一份翻译生成 API 响应和表单选项。

[![Tests](https://github.com/jiannei/laravel-enum/actions/workflows/test.yml/badge.svg?branch=main)](https://github.com/jiannei/laravel-enum/actions/workflows/test.yml)
[![Coverage](https://github.com/jiannei/laravel-enum/actions/workflows/coverage.yml/badge.svg?branch=main)](https://github.com/jiannei/laravel-enum/actions/workflows/coverage.yml)
[![Laravel Pint](https://img.shields.io/badge/Laravel%20Pint-Enabled-brightgreen?style=flat&logo=laravel)](https://laravel.com/docs/pint)
[![Pest](https://img.shields.io/badge/Pest-Enabled-brightgreen?style=flat&logo=php)](https://pestphp.com)
[![Larastan](https://img.shields.io/badge/Larastan-Level%209-brightgreen?style=flat&logo=php)](https://github.com/larastan/larastan)
[![Latest Stable Version](https://poser.pugx.org/jiannei/laravel-enum/v)](https://packagist.org/packages/jiannei/laravel-enum)
[![Total Downloads](https://poser.pugx.org/jiannei/laravel-enum/downloads)](https://packagist.org/packages/jiannei/laravel-enum)
[![Monthly Downloads](https://poser.pugx.org/jiannei/laravel-enum/d/monthly)](https://packagist.org/packages/jiannei/laravel-enum)
[![License](https://poser.pugx.org/jiannei/laravel-enum/license)](https://packagist.org/packages/jiannei/laravel-enum)

中文文档 | [English](README_EN.md)

## 安装

**5.0.0** 仅支持 Laravel 13，要求 PHP `^8.3`。

```shell
composer require "jiannei/laravel-enum:^5.0"
```

## 快速上手

在以 `int` 或 `string` 为底层类型的 [PHP 枚举](https://www.php.net/manual/zh/language.enumerations.php)中引入 `EnumEnhance`。下面的例子把表单提交的用户类型转换为枚举成员，再生成下拉选项。

**`app/Enums/UserType.php`**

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

```php
use App\Enums\UserType;

$type = UserType::fromValue('02');  // UserType::SUBSCRIBER
$type->is(UserType::SUBSCRIBER);    // true
UserType::fromName('MODERATOR');    // UserType::MODERATOR
UserType::hasValue('2e0');          // false
$options = UserType::toSelectArray();
```

未配置翻译时，`$options` 为 `[0 => 'administrator', 1 => 'moderator', 2 => 'subscriber']`。按[多语言描述](#多语言描述)配置中文翻译后，同一调用会返回 `[0 => '管理员', 1 => '主持人', 2 => '订阅用户']`。

## 从 4.x 升级到 5.0

- 确认项目使用 Laravel 13 和 PHP `^8.3`。5.x 不再支持 Lumen。
- 移除 `hasName()` 和 `hasValue()` 的第二个参数 `$strict`。名称区分大小写，`hasValue()` 与 `fromValue()` 使用相同的匹配规则。
- 检查表单输入。整数枚举接受 `'02'`，拒绝 `'+2'`、`'2e0'` 和越界整数。字符串枚举保留前导零。需要区分整数和字符串时，请先检查输入类型。
- 检查语言文件。翻译结果为数组等非字符串值时，`description()` 会根据成员名生成标签，例如 `IN_PROGRESS` 显示为 `in progress`。

## 使用指南

### 基础使用

```php
// 获取枚举的值
UserType::ADMINISTRATOR->value; // 0

// 获取枚举的名称
UserType::ADMINISTRATOR->name(); // 'ADMINISTRATOR'

// 获取枚举的值（通过方法）
UserType::ADMINISTRATOR->value(); // 0

// 获取所有已定义枚举的名称
$names = UserType::names(); // ['ADMINISTRATOR', 'MODERATOR', 'SUBSCRIBER']

// 获取所有已定义枚举的值
$values = UserType::values(); // [0, 1, 2]

// 获取枚举数量
$count = UserType::count(); // 3
```

### 枚举校验

```php
// 检查定义的枚举中是否包含某个「枚举值」
UserType::hasValue(1); // true
UserType::hasValue(-1); // false

// 检查定义的枚举中是否包含某个「枚举名称」
UserType::hasName('MODERATOR'); // true
UserType::hasName('ADMIN'); // false
UserType::hasName('moderator'); // false
UserType::fromValue(' 02 '); // UserType::SUBSCRIBER
UserType::hasValue('2e0'); // false
```

### 枚举实例化

名称区分大小写。整数枚举接受十进制整数和整数字符串，允许前后空白、负号及前导零。小数、科学计数法、正号和超出 PHP 整数范围的字符串均不匹配。字符串枚举将整数转为字符串后精确匹配，`'0123'` 和 `'123'` 是两个不同的值。

```php
// 通过 value 实例化
$admin = UserType::fromValue(0); // UserType::ADMINISTRATOR

// 通过 name 实例化
$admin = UserType::fromName('ADMINISTRATOR'); // UserType::ADMINISTRATOR

// 通过 name/value 智能猜测
$subscriber = UserType::guess(2); // UserType::SUBSCRIBER
$subscriber = UserType::guess('SUBSCRIBER'); // UserType::SUBSCRIBER

// 获取随机枚举实例
$random = UserType::random(); // 随机返回一个枚举实例
```

`guess()` 先查名称，再查值。如果一个成员的名称也是另一个成员的值，使用 `fromValue()` 可以明确指定按值查找。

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

### 枚举比较

```php
$admin = UserType::ADMINISTRATOR;

// 检查是否等于某个枚举
$admin->is(UserType::ADMINISTRATOR); // true
$admin->is(UserType::SUBSCRIBER); // false

// 检查是否不等于某个枚举
$admin->isNot(UserType::SUBSCRIBER); // true
$admin->isNot(UserType::ADMINISTRATOR); // false

// 检查是否为多个枚举中的任意一个
$admin->isAny(UserType::ADMINISTRATOR, UserType::MODERATOR); // true
$admin->isAny(UserType::MODERATOR, UserType::SUBSCRIBER); // false
```

### 枚举位置和导航

```php
$admin = UserType::ADMINISTRATOR;
$moderator = UserType::MODERATOR;
$subscriber = UserType::SUBSCRIBER;

// 检查是否为第一个枚举
$admin->isFirst(); // true
$moderator->isFirst(); // false

// 检查是否为最后一个枚举
$subscriber->isLast(); // true
$admin->isLast(); // false

// 获取下一个枚举（如果是最后一个则返回 null）
$admin->next(); // UserType::MODERATOR
$moderator->next(); // UserType::SUBSCRIBER
$subscriber->next(); // null

// 获取上一个枚举（如果是第一个则返回 null）
$admin->previous(); // null
$moderator->previous(); // UserType::ADMINISTRATOR
$subscriber->previous(); // UserType::MODERATOR
```

### 数组转换

以下输出使用[中文翻译配置](#多语言描述)。

```php
// 转换为详细数组
$array = UserType::toArray();
/*
[
    ['name' => 'ADMINISTRATOR', 'value' => 0, 'description' => '管理员'],
    ['name' => 'MODERATOR', 'value' => 1, 'description' => '主持人'],
    ['name' => 'SUBSCRIBER', 'value' => 2, 'description' => '订阅用户'],
]
*/

// 转换为选择数组（适用于下拉框等场景）
$selectArray = UserType::toSelectArray(); // 支持多语言配置
/*
[
    0 => '管理员',
    1 => '主持人',
    2 => '订阅用户',
]
*/

// 自定义组对应语言目录中的 custom_group.php
$selectArray = UserType::toSelectArray('custom_group');
```

### 多语言描述

在 Laravel 应用中创建 `lang/zh_CN/enums.php`，将当前语言设置为 `zh_CN`。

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

```php
// 获取默认语言描述
UserType::ADMINISTRATOR->description(); // '管理员'

// 获取指定本地化组的描述
UserType::ADMINISTRATOR->description('custom_group');

// 在数组转换中使用多语言
$array = UserType::toArray('custom_group');
$selectArray = UserType::toSelectArray('custom_group');
```

默认翻译键为 `enums.{枚举完整类名}.{成员名}`。未绑定翻译器、缺少翻译或结果不是字符串时，成员名转为小写并将下划线替换为空格，例如 `IN_PROGRESS` 显示为 `in progress`。仅实现翻译接口的翻译器返回原键时，也视为缺失。

也可以在枚举内定义 `description()`。`toArray()` 和 `toSelectArray()` 都会传入指定的本地化组。

```php
enum PaymentStatus: string
{
    use \Jiannei\Enum\Laravel\Support\Traits\EnumEnhance;

    case PAID = 'paid';

    public function description(string $localizationGroup = 'enums'): string
    {
        return $localizationGroup === 'short' ? 'OK' : '已支付';
    }
}

PaymentStatus::PAID->description();         // '已支付'
PaymentStatus::toArray()[0]['description']; // '已支付'
PaymentStatus::toSelectArray('short');      // ['paid' => 'OK']
```

### 错误处理

未命中时，`hasName()` 和 `hasValue()` 返回 `false`，`fromName()`、`fromValue()` 和 `guess()` 抛出 `ValueError`。异常消息会列出合法选项。

```php
try {
    $type = UserType::fromValue(999);
} catch (\ValueError $error) {
    $type = null;
}
```

### 实际应用示例

#### 表单请求校验

Laravel 的 `Rule::enum()` 使用原生 `tryFrom()`，可能接受 `'+2'` 或 `'2e0'`。如果后续调用 `fromValue()`，请先检查输入是整数或字符串，再用 `hasValue()` 校验。这样 `'02'` 会匹配 2，布尔值、浮点数和数组会在转换前被拒绝。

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
                        $fail('无效的用户类型。');
                    }
                },
            ],
        ];
    }
}
```

#### 控制器

```php
<?php

namespace App\Http\Controllers;

use App\Enums\UserType;
use App\Http\Requests\FilterUsersRequest;
use App\Models\User;

class UserController extends Controller
{
    public function index(FilterUsersRequest $request)
    {
        $userType = UserType::fromValue($request->validated()['type']);

        $users = User::where('type', $userType->value)->get();

        return response()->json([
            'users' => $users,
            'current_type' => [
                'name' => $userType->name(),
                'value' => $userType->value(),
                'description' => $userType->description(),
                'is_admin' => $userType->is(UserType::ADMINISTRATOR),
            ]
        ]);
    }

    public function getTypes()
    {
        return response()->json([
            'types' => UserType::toSelectArray(),
            'count' => UserType::count(),
        ]);
    }
}
```

#### 模型中的枚举转换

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
        return $this->type->isAny(UserType::ADMINISTRATOR, UserType::MODERATOR);
    }

    public function getNextRole(): ?UserType
    {
        return $this->type->next();
    }
}
```

### 相关资源

- [获取请求中的枚举值](https://laravel.com/docs/13.x/requests#retrieving-enum-input-values)
- [枚举校验规则](https://laravel.com/docs/13.x/validation#rule-enum)
- [Eloquent 枚举转换](https://laravel.com/docs/13.x/eloquent-mutators#enum-casting)
- [社区讨论：教你更优雅地写 API 之「枚举使用」](https://learnku.com/articles/53015)

## API 参考

完整签名和示例见 [EnumEnhance](src/Support/Traits/EnumEnhance.php) 和[测试用例](https://github.com/jiannei/laravel-enum/tree/main/tests)。

| 方法 | 说明 |
|------|------|
| `names()` / `values()` | 所有 case 的 name / backing value |
| `fromName($name)` / `fromValue($value)` | 按 name / value 取 case，失败抛 `ValueError` |
| `guess($key)` | 先按 name、再按 value 取 case |
| `random()` | 随机 case |
| `description($localizationGroup = 'enums')` | 本地化描述，缺失时根据成员名生成标签 |
| `is()` / `isAny()` | 比较 case |
| `toArray()` / `toSelectArray()` | 数组 / 下拉选项 |

导航与位置方法（`isFirst()`、`isLast()`、`next()`、`previous()`）以及 `Description` 的签名同样以源码为准。

## 测试

```bash
composer install
composer test
php scripts/benchmark.php
```

## License

MIT
