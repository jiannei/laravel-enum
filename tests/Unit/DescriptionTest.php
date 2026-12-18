<?php

/*
 * This file is part of the Jiannei/laravel-enum.
 *
 * (c) Jiannei <jiannei@sinan.fun>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

use Illuminate\Container\Container;
use Illuminate\Contracts\Translation\Translator as TranslatorContract;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Jiannei\Enum\Laravel\Support\Description;
use Jiannei\Enum\Laravel\Tests\Enums\EmptyEnum;
use Jiannei\Enum\Laravel\Tests\Enums\PaymentStatus;
use Jiannei\Enum\Laravel\Tests\Enums\TestEnum;
use Jiannei\Enum\Laravel\Tests\Enums\UserType;

abstract class TranslatorDecorator implements TranslatorContract
{
    public function __construct(protected Translator $inner) {}

    public function get($key, array $replace = [], $locale = null)
    {
        return $this->inner->get($key, $replace, $locale);
    }

    public function choice($key, $number, array $replace = [], $locale = null)
    {
        return $this->inner->choice($key, $number, $replace, $locale);
    }

    public function getLocale()
    {
        return $this->inner->getLocale();
    }

    public function setLocale($locale)
    {
        $this->inner->setLocale($locale);
    }
}

function translatorWith(array $lines, string $locale = 'zh_CN'): Translator
{
    $translator = new Translator(new ArrayLoader, $locale);
    $translator->addLines($lines, $locale);

    return $translator;
}

test('description resolves the conventional key from an injected translator', function () {
    $translator = translatorWith([
        'enums.'.UserType::class.'.ADMINISTRATOR' => '管理员',
    ]);

    $description = new Description($translator);

    expect($description->describe(UserType::ADMINISTRATOR))->toBe('管理员')
        ->and($description->describe(UserType::MODERATOR))->toBe('moderator');
});

test('description respects the localization group', function () {
    $translator = translatorWith([
        'custom.'.UserType::class.'.ADMINISTRATOR' => '自定义管理员',
    ]);

    $description = new Description($translator);

    expect($description->describe(UserType::ADMINISTRATOR, 'custom'))->toBe('自定义管理员')
        ->and($description->describe(UserType::ADMINISTRATOR))->toBe('administrator');
});

test('description falls back when the translation is not a string', function () {
    $translator = translatorWith([
        'enums.'.UserType::class.'.ADMINISTRATOR' => ['nested' => 'array'],
    ]);

    expect((new Description($translator))->describe(UserType::ADMINISTRATOR))->toBe('administrator');
});

test('description falls back without a translator', function () {
    expect((new Description)->describe(TestEnum::TEST_CASE))->toBe('test case');
});

test('description falls back without a container translator', function () {
    $previous = Container::getInstance();

    Container::setInstance(new Container);

    try {
        expect(UserType::ADMINISTRATOR->description())->toBe('administrator')
            ->and(UserType::ADMINISTRATOR->description('missing_group'))->toBe('administrator');
    } finally {
        Container::setInstance($previous);
    }
});

test('array conversions resolve the translator once per batch and respect rebinding', function () {
    $previous = Container::getInstance();
    $container = new Container;
    $resolutions = 0;
    $container->beforeResolving('translator', function () use (&$resolutions): void {
        $resolutions++;
    });

    Container::setInstance($container);

    try {
        expect(EmptyEnum::toArray())->toBe([])
            ->and(PaymentStatus::toSelectArray('custom'))->toBe(['paid' => 'Paid'])
            ->and($resolutions)->toBe(0);

        expect(UserType::toArray()[0]['description'])->toBe('administrator')
            ->and($resolutions)->toBe(1);

        $key = 'enums.'.UserType::class.'.ADMINISTRATOR';
        $container->instance('translator', translatorWith([$key => 'First']));
        $resolutions = 0;
        expect(UserType::toSelectArray()[0])->toBe('First')
            ->and($resolutions)->toBe(1);

        // Count only resolutions made by the batch after rebinding.
        $container->instance('translator', translatorWith([$key => 'Second']));
        $resolutions = 0;
        expect(UserType::toArray()[0]['description'])->toBe('Second')
            ->and($resolutions)->toBe(1);
    } finally {
        Container::setInstance($previous);
    }
});

test('a contract-only translator supports strings and falls back for missing or invalid results', function () {
    $translator = $this->createStub(TranslatorContract::class);
    $translator->method('get')->willReturnCallback(fn ($key) => match ($key) {
        'enums.'.UserType::class.'.ADMINISTRATOR' => '管理员',
        'enums.'.UserType::class.'.MODERATOR' => '0',
        'enums.'.UserType::class.'.SUBSCRIBER' => '',
        'invalid.'.UserType::class.'.MODERATOR' => ['nested'],
        default => $key,
    });

    $description = new Description($translator);

    expect($description->describe(UserType::ADMINISTRATOR))->toBe('管理员')
        ->and($description->describe(UserType::MODERATOR))->toBe('0')
        ->and($description->describe(UserType::SUBSCRIBER))->toBe('')
        ->and($description->describe(UserType::MODERATOR, 'invalid'))->toBe('moderator')
        ->and($description->describe(TestEnum::TEST_CASE))->toBe('test case');
});

test('the framework translator determines whether a translation exists', function () {
    $key = 'enums.'.UserType::class.'.ADMINISTRATOR';
    $translator = $this->createMock(Translator::class);
    $translator->expects($this->exactly(2))->method('has')->willReturn(false, true);
    $translator->expects($this->once())->method('get')->with($key)->willReturn($key);
    $description = new Description($translator);

    expect($description->describe(UserType::ADMINISTRATOR))->toBe('administrator')
        ->and($description->describe(UserType::ADMINISTRATOR))->toBe($key);
});

test('a translator decorator can check a key without triggering a missing translation callback', function () {
    $key = 'enums.'.UserType::class.'.ADMINISTRATOR';
    $inner = $this->createMock(Translator::class);
    $inner->expects($this->exactly(2))->method('has')->willReturn(false, true);
    $inner->expects($this->once())->method('get')->with($key)->willReturn($key);

    $decorator = new class($inner) extends TranslatorDecorator
    {
        public function has(string $key): bool
        {
            return $this->inner->has($key);
        }
    };

    $description = new Description($decorator);
    expect($description->describe(TestEnum::TEST_CASE))->toBe('test case')
        ->and($description->describe(UserType::ADMINISTRATOR))->toBe($key);
});

test('an incompatible has method is ignored for single and batch descriptions', function (string $signature) {
    $inner = translatorWith(['enums.'.TestEnum::class.'.TEST_CASE' => 'Translated']);
    $translator = match ($signature) {
        'required locale' => new class($inner) extends TranslatorDecorator
        {
            public function has(string $key, string $locale): bool
            {
                return $this->inner->has($key, $locale);
            }
        },
        'array key' => new class($inner) extends TranslatorDecorator
        {
            public function has(array $keys): bool
            {
                return false;
            }
        },
        'private with magic dispatch' => new class($inner) extends TranslatorDecorator
        {
            private function has(string $key): bool
            {
                return false;
            }

            public function __call($method, $arguments)
            {
                throw new BadMethodCallException($method);
            }
        },
        'no key' => new class($inner) extends TranslatorDecorator
        {
            public function has(): bool
            {
                return false;
            }
        },
    };

    $previous = Container::getInstance();
    $container = new Container;
    $container->instance('translator', $translator);
    Container::setInstance($container);

    try {
        expect(TestEnum::TEST_CASE->description())->toBe('Translated')
            ->and(TestEnum::ANOTHER_CASE->description())->toBe('another case')
            ->and(array_column(TestEnum::toArray(), 'description'))->toBe(['Translated', 'another case'])
            ->and(TestEnum::toSelectArray())->toBe(['test' => 'Translated', 'another' => 'another case']);
    } finally {
        Container::setInstance($previous);
    }
})->with(['required locale', 'array key', 'private with magic dispatch', 'no key']);

test('untyped and mixed keys support explicit translation checks', function () {
    $key = 'enums.'.TestEnum::class.'.TEST_CASE';
    $inner = translatorWith([$key => $key]);
    $untyped = new class($inner) extends TranslatorDecorator
    {
        public function has($key, $locale = null): bool
        {
            return true;
        }
    };
    $mixed = new class($inner) extends TranslatorDecorator
    {
        public function has(mixed $key): bool
        {
            return true;
        }
    };

    expect((new Description($untyped))->describe(TestEnum::TEST_CASE))->toBe($key)
        ->and((new Description($mixed))->describe(TestEnum::TEST_CASE))->toBe($key);
});

test('a compatible has method accepts union keys and propagates its own errors', function () {
    $translator = new class(translatorWith([])) extends TranslatorDecorator
    {
        public function has(string|array $key, ?string $locale = null): bool
        {
            throw new RuntimeException('Lookup failed');
        }
    };

    expect(fn () => (new Description($translator))->describe(TestEnum::TEST_CASE))
        ->toThrow(RuntimeException::class, 'Lookup failed');
});
