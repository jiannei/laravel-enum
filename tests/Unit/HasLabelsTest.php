<?php

use Jiannei\Enum\Laravel\Concerns\HasLabels;
use Jiannei\Enum\Laravel\Tests\Enums\PaymentStatus;
use Jiannei\Enum\Laravel\Tests\Enums\StringCode;
use Jiannei\Enum\Laravel\Tests\Enums\UserType;

enum Visibility: string
{
    use HasLabels;

    case ReadOnly = 'r';
    case READ_WRITE = 'rw';
}

enum CustomLabel: int
{
    use HasLabels;

    case ReadOnly = 1;

    public function label(): string
    {
        return '只读';
    }
}

enum CustomOption: string
{
    use HasLabels;

    case PendingPayment = 'pending';

    public function toOption(): array
    {
        return ['name' => $this->name, 'value' => $this->value, 'label' => $this->label()];
    }
}

test('labels work without a booted application and support both naming styles', function () {
    expect(Visibility::ReadOnly->label())->toBe('Read Only')
        ->and(Visibility::READ_WRITE->label())->toBe('Read Write')
        ->and(Visibility::labels())->toBe(['r' => 'Read Only', 'rw' => 'Read Write'])
        ->and(UserType::ADMINISTRATOR->label())->toBe('Administrator')
        ->and(PaymentStatus::PAID->label())->toBe('Payment received');
});

test('overriding label changes every presentation of a case', function () {
    $option = ['value' => 1, 'label' => '只读'];

    expect(CustomLabel::ReadOnly->toOption())->toBe($option)
        ->and(CustomLabel::options())->toBe([$option])
        ->and(CustomLabel::labels())->toBe([1 => '只读']);
});

test('options use the public toOption override and labels remain a simple map', function () {
    expect(CustomOption::options())->toBe([
        ['name' => 'PendingPayment', 'value' => 'pending', 'label' => 'Pending Payment'],
    ])->and(CustomOption::labels())->toBe(['pending' => 'Pending Payment']);
});

test('options keep numeric strings as strings and always encode as a JSON list', function () {
    $options = StringCode::options();

    expect($options)->toBe([
        ['value' => 'B', 'label' => 'A'],
        ['value' => 'C', 'label' => 'B'],
        ['value' => '0', 'label' => 'Zero'],
        ['value' => '123', 'label' => 'Number'],
        ['value' => '0123', 'label' => 'Padded'],
    ])->and(json_encode($options))->toStartWith('[')
        ->and(StringCode::labels())->toBe(['B' => 'A', 'C' => 'B', 0 => 'Zero', 123 => 'Number', '0123' => 'Padded']);
});
