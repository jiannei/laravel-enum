<?php

use Illuminate\Contracts\Translation\Translator as TranslatorContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Rule;
use Jiannei\Enum\Laravel\Tests\Enums\PaymentStatus;
use Jiannei\Enum\Laravel\Tests\Enums\TestEnum;
use Jiannei\Enum\Laravel\Tests\Enums\UserType;

test('a case, API options and form labels use the same translations in declaration order', function () {
    $options = [
        ['value' => 0, 'label' => '管理员'],
        ['value' => 1, 'label' => '主持人'],
        ['value' => 2, 'label' => '订阅用户'],
    ];

    expect(UserType::ADMINISTRATOR->label())->toBe('管理员')
        ->and(UserType::ADMINISTRATOR->toOption())->toBe($options[0])
        ->and(UserType::options())->toBe($options)
        ->and(UserType::collect()->map->toOption()->all())->toBe($options)
        ->and(UserType::labels())->toBe(['管理员', '主持人', '订阅用户'])
        ->and(response()->json(UserType::options())->getData(true))->toBe($options);
});

test('missing or non-string translations fall back without invoking the missing key handler', function () {
    Lang::handleMissingKeysUsing(fn () => throw new RuntimeException('Unexpected missing translation'));

    expect(TestEnum::TEST_CASE->label())->toBe('Test Case')
        ->and(TestEnum::ANOTHER_CASE->label())->toBe('Another Case');
});

test('a contract-only translator supports labels and falls back on missing or non-string results', function () {
    $translator = $this->createStub(TranslatorContract::class);
    $translator->method('get')->willReturnCallback(fn (string $key) => match ($key) {
        'enums.'.UserType::class.'.ADMINISTRATOR' => 'Custom admin',
        'enums.'.UserType::class.'.MODERATOR' => ['nested'],
        default => $key,
    });
    app()->instance('translator', $translator);

    expect(UserType::ADMINISTRATOR->label())->toBe('Custom admin')
        ->and(UserType::labels())->toBe(['Custom admin', 'Moderator', 'Subscriber'])
        ->and(PaymentStatus::PAID->label())->toBe('Payment received');
});

test('labels use the current container binding after the translator is replaced', function () {
    expect(UserType::ADMINISTRATOR->label())->toBe('管理员');

    $translator = new Translator(new ArrayLoader, 'zh_CN');
    $translator->addLines(['enums.'.UserType::class.'.ADMINISTRATOR' => '新管理员'], 'zh_CN');
    app()->instance('translator', $translator);

    expect(UserType::ADMINISTRATOR->label())->toBe('新管理员')
        ->and(UserType::options()[0]['label'])->toBe('新管理员')
        ->and(UserType::labels()[0])->toBe('新管理员');
});

test('valid translations are not replaced just because they are falsey strings', function () {
    Lang::addLines([
        'enums.'.TestEnum::class.'.TEST_CASE' => '0',
        'enums.'.TestEnum::class.'.ANOTHER_CASE' => '',
    ], 'zh_CN');

    expect(TestEnum::labels())->toBe(['test' => '0', 'another' => '']);
});

test('JSON labels preserve falsey strings and explicit key translations', function (string $label) {
    $loader = new ArrayLoader;
    $loader->addMessages('zh_CN', '*', ['orders.payment.paid' => $label]);
    app()->instance('translator', new Translator($loader, 'zh_CN'));

    expect(PaymentStatus::PAID->label())->toBe($label)
        ->and(PaymentStatus::options())->toBe([['value' => 'paid', 'label' => $label]])
        ->and(PaymentStatus::labels())->toBe(['paid' => $label]);
})->with(['0', '', 'orders.payment.paid']);

test('custom JSON translation keys and default labels follow locale changes', function () {
    foreach ([['zh_CN', '已支付'], ['en', 'Payment received'], ['zh_CN', '已支付']] as [$locale, $label]) {
        app()->setLocale($locale);
        $option = ['value' => 'paid', 'label' => $label];

        expect(PaymentStatus::PAID->label())->toBe($label)
            ->and(PaymentStatus::PAID->toOption())->toBe($option)
            ->and(PaymentStatus::options())->toBe([$option])
            ->and(PaymentStatus::labels())->toBe(['paid' => $label]);
    }
});

test('external input is checked before PHP can coerce request values', function () {
    $request = Request::create('/', 'GET', ['invalid' => false, 'valid' => '02', 'exponent' => '2e0']);

    expect(UserType::tryFromInput($request->input('invalid')))->toBeNull()
        ->and(UserType::tryFromInput($request->input('exponent')))->toBeNull()
        ->and(UserType::fromInput($request->input('valid')))->toBe(UserType::SUBSCRIBER)
        ->and($request->enum('valid', UserType::class))->toBe(UserType::SUBSCRIBER);
});

test('presentation methods do not change native serialization, Eloquent casts or validation', function () {
    $user = new class extends Model {};
    $user->mergeCasts(['type' => UserType::class])->setRawAttributes(['type' => 1]);

    expect($user->type)->toBe(UserType::MODERATOR)
        ->and($user->toArray())->toBe(['type' => 1])
        ->and($user->toJson())->toBe('{"type":1}')
        ->and(UserType::collect()->toJson())->toBe('[0,1,2]')
        ->and(Rule::enum(UserType::class)->only(UserType::MODERATOR)->passes('type', 1))->toBeTrue()
        ->and(Rule::enum(UserType::class)->except(UserType::MODERATOR)->passes('type', 1))->toBeFalse();
});
