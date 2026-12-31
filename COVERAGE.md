# 测试与覆盖率

[测试工作流](.github/workflows/test.yml) 在 PHP 8.3–8.5 上测试 Laravel 12，在 PHP 8.3–8.6 上测试 Laravel 13，同时运行 Pint、Larastan 和依赖审计。PHP 8.3 还为每个 Laravel 主版本运行 `composer update --prefer-lowest --prefer-stable`，测试 Composer 在当前依赖约束和安全检查下能安装的最低版本组合。

[覆盖率工作流](.github/workflows/coverage.yml) 使用 PHP 8.3、Laravel 13 和 Xdebug。Pest 检查 `src/` 的覆盖率，低于 **80%** 时任务失败。工作流将 Clover 格式的 `coverage.xml` 上传到 Codecov。上传失败不会改变 Pest 的检查结果。

## 本地验证

在项目根目录使用 PHP 8.3 或更高的 PHP 8.x 版本安装开发依赖并运行测试。

```bash
composer install
composer test
vendor/bin/pint --test
composer analyse
```

安装并启用 Xdebug 后，检查 CLI 是否加载了该扩展，再运行覆盖率脚本。

```bash
php --ri xdebug
composer test-coverage
composer test-coverage-html
```

`composer test-coverage` 使用与 CI 相同的 80% 门槛。`composer test-coverage-html` 生成 `coverage-html/index.html`，可以查看未覆盖的代码行。

## 指定 Laravel 版本

使用 Composer 的临时约束选择 Laravel 版本，不需要改动 `composer.json`。请在 PHP 8.3–8.5 上运行 Laravel 12 测试：Testbench 10 依赖 Symfony Process 7，与 PHP 8.6 上的 Pest 5 依赖不兼容。此限制只涉及开发工具。

```bash
composer update --with 'laravel/framework:^12.0' --prefer-stable
composer test
composer update --with 'laravel/framework:^13.0' --prefer-stable
composer test
```

## 其他检查

- `bash scripts/validate-ci.sh` 校验 Composer 配置、PHP 语法和 GitHub Actions 工作流。需在 `PATH` 中提供 `actionlint`，版本见测试工作流。

## 查询基准

`php scripts/benchmark.php` 默认分别测量内存和耗时。比较不同提交时，请使用相同的 PHP、OPcache 和 JIT 配置。

- `--time` 只测耗时。每组运行 7 轮，每轮查询 5 万次，报告各轮数据和中位数，单位为纳秒。
- `--memory` 只测内存，需要 CLI 启用 `proc_open`。每个枚举的 `tryFromName()` 和 `tryFromInput()` 分别启动独立的 PHP 进程。先加载枚举成员，再测首次命中和重复命中，单位为字节。

| 内存字段 | 含义 |
|---|---|
| `before` / `after` | 首次查询前后的 PHP 内存用量 |
| `retained` | 首次查询后仍占用的内存增量，包含 PHP 引擎的初始化开销 |
| `repeat` | 再次执行同一查询后的额外增量 |
| `peak_extra` | 首次查询期间的峰值相对 `before` 的增量。若 PHP 禁用了峰值重置或读取函数，该字段显示 `n/a`，其他指标照常输出 |
