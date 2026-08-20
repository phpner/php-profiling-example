<?php

declare(strict_types=1);

use Phpner\Profiling\EmailFixture;
use Phpner\Profiling\EmailNormalizer;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$mode = $argv[1] ?? null;
$rowCount = isset($argv[2]) ? (int) $argv[2] : EmailFixture::DEFAULT_ROW_COUNT;
$definitions = [
    'baseline' => [
        'label' => 'array_unique + FILTER_VALIDATE_EMAIL',
        'runner' => static fn (array $rows): array => EmailNormalizer::withArrayUnique(
            $rows,
            EmailNormalizer::validateWithFilter(...),
        ),
    ],
    'set' => [
        'label' => 'set + FILTER_VALIDATE_EMAIL',
        'runner' => static fn (array $rows): array => EmailNormalizer::withSet(
            $rows,
            EmailNormalizer::validateWithFilter(...),
        ),
    ],
    'shape' => [
        'label' => 'set + simple shape check (different behavior)',
        'runner' => static fn (array $rows): array => EmailNormalizer::withSet(
            $rows,
            EmailNormalizer::validateSimpleShape(...),
        ),
    ],
];

if (!is_string($mode) || !isset($definitions[$mode])) {
    fwrite(STDERR, "Usage: php examples/emails/run.php baseline|set|shape [rows]\n");
    exit(1);
}

$rows = EmailFixture::generate($rowCount);
gc_collect_cycles();
memory_reset_peak_usage();
$baselineMemory = memory_get_usage(false);
$startedAt = hrtime(true);
$result = $definitions[$mode]['runner']($rows);
$elapsedSeconds = (hrtime(true) - $startedAt) / 1_000_000_000;
$peakDelta = memory_get_peak_usage(false) - $baselineMemory;

printf("Mode: %s\n", $definitions[$mode]['label']);
printf("Time: %.6f s\n", $elapsedSeconds);
printf("Incremental peak: %.2f MiB\n", $peakDelta / 1_048_576);
printf("Input rows: %s\n", number_format($rowCount));
printf("Output rows: %s\n", number_format(count($result)));
