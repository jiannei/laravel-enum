# laravel-enum

[English](README_EN.md)

## 安装

需要 PHP `^8.3`（启用 `ext-filter`）和 Laravel 12 或 13。

本文档对应 **5.0 开发版**。API 尚未稳定，以下示例使用了已发布的 `v5.0.0` 中尚未提供的功能。

在 Laravel 应用根目录执行：

```shell
composer require "jiannei/laravel-enum:dev-main"
```

## 配置

无需注册服务提供者或发布配置文件。在 `app/Enums/UserType.php` 中定义一个 `int` 或 `string` 类型的原生枚举：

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

**可选：配置中文标签。** 在 `.env` 中设置 `APP_LOCALE=zh_CN`，并创建 `lang/zh_CN/enums.php`：

```php
<?php

return [
    App\Enums\UserType::class => [
        'Admin' => '管理员',
        'ReadOnly' => '只读用户',
    ],
];
```

没有翻译时，`ReadOnly` 默认显示为 `Read Only`。也可以在枚举中重写 `label()` 自定义标签。

## 使用

```php
use App\Enums\UserType;

UserType::names();               // ['Admin', 'ReadOnly']
UserType::values();              // [1, 2]
UserType::collect()->first();    // UserType::Admin

UserType::fromName('Admin');     // UserType::Admin
UserType::tryFromName('admin');  // null
UserType::fromInput(' 01 ');     // UserType::Admin
UserType::tryFromInput('1e0');   // null

UserType::Admin->label();        // '管理员'
UserType::Admin->toOption();     // ['value' => 1, 'label' => '管理员']
UserType::labels();              // [1 => '管理员', 2 => '只读用户']
```

`fromName()` 按名称查找，区分大小写。`fromInput()` 只按值查找，输入必须是整数或字符串。未命中时，两者抛出 `ValueError`；对应的 `tryFromName()` 和 `tryFromInput()` 返回 `null`。

- `int` 枚举允许两端空白、负号和前导零，拒绝 `'+1'`、`'1.0'`、`'1e0'` 和溢出的整数。
- `string` 枚举按原样匹配字符串。整数 `1` 转为 `'1'`，不会匹配 `'01'`。

`InteractsWithEnums` 组合了 `HasCases`、`ParsesInput` 和 `HasLabels`，三者也可单独使用。需要比较或导航时，可额外引入同一命名空间下的 `ComparesCases`（`is()`、`in()`）或 `NavigatesCases`（`next()`、`previous()`）。

## 示例

**API：返回选项列表或单个选项**

在 `routes/web.php` 中添加：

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

`GET /user-types` 返回以下列表。`GET /user-types/01` 返回第一项，`GET /user-types/Admin` 返回 `404`。

```json
[
    {"value": 1, "label": "管理员"},
    {"value": 2, "label": "只读用户"}
]
```

**Blade：生成下拉选项**

```blade
<select name="type">
    @foreach (\App\Enums\UserType::labels() as $value => $label)
        <option value="{{ $value }}">{{ $label }}</option>
    @endforeach
</select>
```
