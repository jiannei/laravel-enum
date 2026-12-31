<?php

use Jiannei\Enum\Laravel\Enums\HttpStatusCode;
use Jiannei\Enum\Laravel\Tests\Enums\UserType;

require __DIR__.'/../vendor/autoload.php';

const ITERATIONS = 50000;
const ROUNDS = 7;
const ENUMS = [UserType::class, HttpStatusCode::class];
const METHODS = ['tryFromName', 'tryFromInput'];

// Run before allocating any timing samples, in a fresh process for each cache.
if (($argv[1] ?? null) === '--probe') {
    $enum = $argv[2] ?? '';
    $method = $argv[3] ?? '';
    if (! in_array($enum, ENUMS, true) || ! in_array($method, METHODS, true)) {
        throw new InvalidArgumentException('Unknown enum or lookup method.');
    }

    $first = $enum::cases()[0];
    $key = $method === 'tryFromName' ? $first->name : $first->value;
    gc_collect_cycles();
    $canMeasurePeak = function_exists('memory_reset_peak_usage') && function_exists('memory_get_peak_usage');
    if ($canMeasurePeak) {
        memory_reset_peak_usage();
    }

    $before = memory_get_usage();
    $hit = $enum::$method($key);
    $after = memory_get_usage();
    $peak = $canMeasurePeak ? memory_get_peak_usage() - $before : 'n/a';
    $repeat = $enum::$method($key);
    $again = memory_get_usage();

    if ($hit !== $first || $repeat !== $first) {
        throw new RuntimeException("Unexpected miss for $enum::$method");
    }

    printf("%s::%s  before=%d  after=%d  retained=%+d  repeat=%+d  peak_extra=%s\n",
        $enum, $method, $before, $after, $after - $before, $again - $after, $peak);
    exit(0);
}

$mode = $argv[1] ?? '--all';
if (! in_array($mode, ['--time', '--memory', '--all'], true)) {
    fwrite(STDERR, "Usage: php scripts/benchmark.php [--time|--memory|--all]\n");
    exit(1);
}

$settings = [];
foreach (['opcache.enable', 'opcache.enable_cli', 'opcache.jit', 'opcache.jit_buffer_size'] as $name) {
    $settings[] = $name.'='.ini_get($name);
}
printf("PHP %s, %s\n", PHP_VERSION, implode(', ', $settings));

if ($mode !== '--time') {
    if (! function_exists('proc_open')) {
        fwrite(STDERR, "Memory measurements need proc_open. Use --time for timing only.\n");
        exit(1);
    }

    // CLI -d options are not inherited by child PHP processes.
    $php = [PHP_BINARY];
    foreach ($settings as $setting) {
        $php[] = '-d';
        $php[] = $setting;
    }

    echo "Lookup memory in bytes, one process per enum and method\n";
    foreach (ENUMS as $enum) {
        foreach (METHODS as $method) {
            $command = [...$php, __FILE__, '--probe', $enum, $method];
            // Only the parent writes to stdout, including when redirected to a file.
            $process = proc_open($command, [1 => ['pipe', 'w']], $pipes);
            if (! is_resource($process)) {
                throw new RuntimeException("Cannot start memory probe for $enum::$method");
            }

            $result = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            if (proc_close($process) !== 0 || $result === false || $result === '') {
                throw new RuntimeException("Memory probe failed for $enum::$method");
            }
            echo $result;
        }
    }
}

if ($mode === '--memory') {
    exit(0);
}

printf("%d iterations per round, %d rounds, times in ns per lookup\n", ITERATIONS, ROUNDS);
foreach (ENUMS as $enum) {
    $cases = $enum::cases();
    $first = $cases[0];
    $last = $cases[array_key_last($cases)];
    printf("\n%s (%d cases)\n", $enum, count($cases));

    $lookups = [
        'name first' => fn () => $enum::tryFromName($first->name),
        'name last' => fn () => $enum::tryFromName($last->name),
        'name miss' => fn () => $enum::tryFromName('MISSING'),
        'value first' => fn () => $enum::tryFromInput($first->value),
        'value last' => fn () => $enum::tryFromInput($last->value),
        'value miss' => fn () => $enum::tryFromInput(-1),
        'numeric string' => fn () => $enum::tryFromInput((string) $last->value),
    ];

    foreach ($lookups as $label => $lookup) {
        $start = hrtime(true);
        $hit = $lookup();
        $initial = hrtime(true) - $start;
        if (($hit === null) !== str_ends_with($label, 'miss')) {
            throw new RuntimeException("Unexpected result for $enum $label");
        }

        $samples = [];
        for ($round = 0; $round < ROUNDS; $round++) {
            $start = hrtime(true);
            for ($i = 0; $i < ITERATIONS; $i++) {
                $lookup();
            }
            $samples[] = round((hrtime(true) - $start) / ITERATIONS, 1);
        }

        $raw = implode(', ', $samples);
        sort($samples);
        printf("%-15s first call %6d  median %7.1f  [%s]\n", $label, $initial, $samples[intdiv(ROUNDS, 2)], $raw);
    }
}
