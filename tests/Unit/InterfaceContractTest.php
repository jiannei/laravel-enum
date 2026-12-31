<?php

/*
 * This file is part of the Jiannei/laravel-enum.
 *
 * (c) Jiannei <jiannei@sinan.fun>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

use Jiannei\Enum\Laravel\Concerns\ComparesCases;
use Jiannei\Enum\Laravel\Concerns\InteractsWithEnums;
use Jiannei\Enum\Laravel\Concerns\NavigatesCases;

interface ReferenceSignatureExample
{
    public static function &first(string &$value, string &...$others): string;
}

function normalizedType(ReflectionType $type): string
{
    $rendered = (string) $type;
    $parts = explode('|', ltrim($rendered, '?'));
    $nullable = str_starts_with($rendered, '?') || in_array('null', $parts, true);

    $parts = array_values(array_filter($parts, fn (string $part): bool => $part !== 'null'));
    sort($parts);

    return ($nullable ? '?' : '').implode('|', $parts);
}

function reflectedSignature(ReflectionMethod $method): string
{
    $parameters = array_map(function (ReflectionParameter $parameter): string {
        $type = $parameter->getType();
        $signature = $type === null ? '' : normalizedType($type).' ';
        $signature .= $parameter->isPassedByReference() ? '&' : '';
        $signature .= $parameter->isVariadic() ? '...' : '';
        $signature .= '$'.$parameter->getName();

        if ($parameter->isDefaultValueAvailable()) {
            $signature .= ' = '.var_export($parameter->getDefaultValue(), true);
        }

        return $signature;
    }, $method->getParameters());

    $returnType = $method->getReturnType();
    $return = $returnType === null ? '' : normalizedType($returnType);

    // Reflection can resolve self to the declaring class.
    if (ltrim($return, '?') === $method->getDeclaringClass()->getName()) {
        $return = str_starts_with($return, '?') ? '?self' : 'self';
    }

    return ($method->isStatic() ? 'static ' : '').$method->getDeclaringClass()->getShortName()
        .'::'.($method->returnsReference() ? '&' : '').$method->getName()
        .'('.implode(', ', $parameters).')'
        .($return === '' ? '' : ': '.$return);
}

test('signatures distinguish references in parameters and return values', function () {
    $method = new ReflectionMethod(ReferenceSignatureExample::class, 'first');

    expect(reflectedSignature($method))->toBe(
        'static ReferenceSignatureExample::&first(string &$value, string &...$others): string'
    );
});

test('the interface contract matches the implementation', function () {
    $expected = require __DIR__.'/../fixtures/public-api.php';
    $implemented = [];

    foreach ([InteractsWithEnums::class, ComparesCases::class, NavigatesCases::class] as $class) {
        $reflection = new ReflectionClass($class);

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $implemented[] = reflectedSignature($method);
        }
    }

    sort($expected);
    sort($implemented);

    expect($implemented)->toBe($expected);
});
