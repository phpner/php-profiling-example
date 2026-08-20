<?php

declare(strict_types=1);

use Phpner\Profiling\EmailFixture;
use Phpner\Profiling\EmailNormalizer;

require dirname(__DIR__) . '/vendor/autoload.php';

$mode = $argv[1] ?? null;
$rowCount = isset($argv[2]) ? (int) $argv[2] : EmailFixture::DEFAULT_ROW_COUNT;

$definitions = [
    'baseline' => [
        'label' => 'Array unique + filter',
        'semantics' => 'strict_filter',
        'runner' => static fn (array $rows): array => EmailNormalizer::withArrayUnique(
            $rows,
            EmailNormalizer::validateWithFilter(...),
        ),
    ],
    'set' => [
        'label' => 'Set + filter',
        'semantics' => 'strict_filter',
        'runner' => static fn (array $rows): array => EmailNormalizer::withSet(
            $rows,
            EmailNormalizer::validateWithFilter(...),
        ),
    ],
    'shape' => [
        'label' => 'Set + simple shape',
        'semantics' => 'simple_shape',
        'runner' => static fn (array $rows): array => EmailNormalizer::withSet(
            $rows,
            EmailNormalizer::validateSimpleShape(...),
        ),
    ],
];

if (!is_string($mode) || !isset($definitions[$mode])) {
    fwrite(STDERR, "Usage: php bin/benchmark_one.php baseline|set|shape [rows]\n");
    exit(1);
}

try {
    $rows = EmailFixture::generate($rowCount);
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}

gc_collect_cycles();
memory_reset_peak_usage();

$baselineMemory = memory_get_usage(false);
$startedAt = hrtime(true);
$result = $definitions[$mode]['runner']($rows);
$elapsedSeconds = (hrtime(true) - $startedAt) / 1_000_000_000;
$currentDelta = memory_get_usage(false) - $baselineMemory;
$peakDelta = memory_get_peak_usage(false) - $baselineMemory;

$hash = hash_init('sha256');

foreach ($result as $email) {
    hash_update($hash, $email . "\n");
}

$payload = [
    'mode' => $mode,
    'label' => $definitions[$mode]['label'],
    'semantics' => $definitions[$mode]['semantics'],
    'input_rows' => $rowCount,
    'output_rows' => count($result),
    'checksum' => hash_final($hash),
    'elapsed_seconds' => $elapsedSeconds,
    'current_delta_bytes' => $currentDelta,
    'peak_delta_bytes' => $peakDelta,
    'fixture' => EmailFixture::profile($rowCount),
];

echo json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES) . PHP_EOL;
