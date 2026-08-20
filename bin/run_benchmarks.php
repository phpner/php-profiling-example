<?php

declare(strict_types=1);

use Phpner\Profiling\EmailFixture;

require dirname(__DIR__) . '/vendor/autoload.php';

$options = parseOptions(array_slice($argv, 1));
$modes = ['baseline', 'set', 'shape'];
$samples = array_fill_keys($modes, []);

for ($warmup = 0; $warmup < $options['warmups']; $warmup++) {
    foreach ($modes as $mode) {
        runChild($mode, $options['rows'], $options['memory_limit']);
    }
}

for ($iteration = 0; $iteration < $options['iterations']; $iteration++) {
    $offset = $iteration % count($modes);
    $order = array_merge(array_slice($modes, $offset), array_slice($modes, 0, $offset));

    foreach ($order as $mode) {
        $samples[$mode][] = runChild($mode, $options['rows'], $options['memory_limit']);
    }
}

validateSamples($samples);

$summary = buildSummary($samples, $options);
$text = renderText($summary);

echo $text;

if ($options['write']) {
    $resultsDirectory = dirname(__DIR__) . '/results';

    if (!is_dir($resultsDirectory) && !mkdir($resultsDirectory, 0777, true) && !is_dir($resultsDirectory)) {
        throw new RuntimeException("Unable to create {$resultsDirectory}");
    }

    file_put_contents(
        $resultsDirectory . '/benchmark.json',
        json_encode($summary, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL,
    );
    file_put_contents($resultsDirectory . '/benchmark.txt', $text);

    echo "Recorded results/benchmark.json and results/benchmark.txt.\n";
}

/**
 * @param list<string> $arguments
 * @return array{iterations: int, warmups: int, rows: int, memory_limit: string, write: bool}
 */
function parseOptions(array $arguments): array
{
    $options = [
        'iterations' => 10,
        'warmups' => 1,
        'rows' => EmailFixture::DEFAULT_ROW_COUNT,
        'memory_limit' => '512M',
        'write' => false,
    ];

    foreach ($arguments as $argument) {
        if ($argument === '--write') {
            $options['write'] = true;
            continue;
        }

        if (preg_match('/^--(iterations|warmups|rows|memory-limit)=(.+)$/', $argument, $matches) !== 1) {
            throw new InvalidArgumentException("Unknown option: {$argument}");
        }

        $key = str_replace('-', '_', $matches[1]);
        $options[$key] = $key === 'memory_limit' ? $matches[2] : (int) $matches[2];
    }

    if ($options['iterations'] < 1 || $options['warmups'] < 0) {
        throw new InvalidArgumentException('Iterations must be positive and warmups cannot be negative.');
    }

    EmailFixture::profile($options['rows']);

    return $options;
}

/**
 * @return array<string, mixed>
 */
function runChild(string $mode, int $rows, string $memoryLimit): array
{
    $command = [
        PHP_BINARY,
        '-d',
        "memory_limit={$memoryLimit}",
        __DIR__ . '/benchmark_one.php',
        $mode,
        (string) $rows,
    ];
    $pipes = [];
    $process = proc_open(
        $command,
        [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ],
        $pipes,
    );

    if (!is_resource($process)) {
        throw new RuntimeException("Unable to start benchmark mode {$mode}");
    }

    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    if ($exitCode !== 0) {
        throw new RuntimeException("Benchmark mode {$mode} failed: " . trim((string) $stderr));
    }

    $result = json_decode((string) $stdout, true, 512, JSON_THROW_ON_ERROR);

    if (!is_array($result) || ($result['mode'] ?? null) !== $mode) {
        throw new RuntimeException("Benchmark mode {$mode} returned an invalid payload.");
    }

    return $result;
}

/**
 * @param array<string, list<array<string, mixed>>> $samples
 */
function validateSamples(array $samples): void
{
    foreach ($samples as $mode => $modeSamples) {
        $checksums = array_unique(array_column($modeSamples, 'checksum'));
        $outputRows = array_unique(array_column($modeSamples, 'output_rows'));

        if (count($checksums) !== 1 || count($outputRows) !== 1) {
            throw new RuntimeException("Mode {$mode} produced inconsistent output.");
        }
    }

    $baseline = $samples['baseline'][0];
    $set = $samples['set'][0];

    if ($baseline['checksum'] !== $set['checksum'] || $baseline['output_rows'] !== $set['output_rows']) {
        throw new RuntimeException('Baseline and set modes are not behaviorally equivalent.');
    }

    if ($samples['shape'][0]['checksum'] === $baseline['checksum']) {
        throw new RuntimeException('Simple-shape mode unexpectedly matched strict-filter output.');
    }
}

/**
 * @param array<string, list<array<string, mixed>>> $samples
 * @param array{iterations: int, warmups: int, rows: int, memory_limit: string, write: bool} $options
 * @return array<string, mixed>
 */
function buildSummary(array $samples, array $options): array
{
    $results = [];

    foreach ($samples as $mode => $modeSamples) {
        $results[$mode] = [
            'label' => $modeSamples[0]['label'],
            'semantics' => $modeSamples[0]['semantics'],
            'output_rows' => $modeSamples[0]['output_rows'],
            'checksum' => $modeSamples[0]['checksum'],
            'elapsed_seconds' => aggregate(array_column($modeSamples, 'elapsed_seconds')),
            'peak_delta_bytes' => aggregate(array_column($modeSamples, 'peak_delta_bytes')),
            'current_delta_bytes' => aggregate(array_column($modeSamples, 'current_delta_bytes')),
        ];
    }

    return [
        'generated_at' => date(DATE_ATOM),
        'environment' => [
            'php_version' => PHP_VERSION,
            'os' => PHP_OS_FAMILY,
            'architecture' => php_uname('m'),
            'memory_limit' => $options['memory_limit'],
            'opcache_enable_cli' => ini_get('opcache.enable_cli') ?: 'off',
            'jit' => ini_get('opcache.jit') ?: 'disabled',
            'xdebug_loaded' => extension_loaded('xdebug'),
        ],
        'fixture' => EmailFixture::profile($options['rows']),
        'protocol' => [
            'iterations' => $options['iterations'],
            'warmups' => $options['warmups'],
            'isolated_processes' => true,
            'rotating_order' => true,
            'fixture_generation_timed' => false,
            'fixture_memory_included' => false,
        ],
        'comparability' => [
            'baseline_vs_set' => 'equivalent output verified by row count and SHA-256 checksum',
            'shape' => 'not equivalent: deliberately looser validation policy',
        ],
        'results' => $results,
    ];
}

/**
 * @param list<float|int> $values
 * @return array{median: float, min: float, max: float, samples: list<float|int>}
 */
function aggregate(array $values): array
{
    $sorted = $values;
    sort($sorted, SORT_NUMERIC);
    $count = count($sorted);
    $middle = intdiv($count, 2);
    $median = $count % 2 === 0
        ? ((float) $sorted[$middle - 1] + (float) $sorted[$middle]) / 2
        : (float) $sorted[$middle];

    return [
        'median' => $median,
        'min' => (float) $sorted[0],
        'max' => (float) $sorted[$count - 1],
        'samples' => $values,
    ];
}

/**
 * @param array<string, mixed> $summary
 */
function renderText(array $summary): string
{
    $lines = [
        'PHP email-normalization benchmark',
        '=================================',
        'Generated: ' . $summary['generated_at'],
        sprintf(
            'Environment: PHP %s, %s %s, memory_limit=%s, OPcache CLI=%s, JIT=%s, Xdebug=%s',
            $summary['environment']['php_version'],
            $summary['environment']['os'],
            $summary['environment']['architecture'],
            $summary['environment']['memory_limit'],
            $summary['environment']['opcache_enable_cli'],
            $summary['environment']['jit'],
            $summary['environment']['xdebug_loaded'] ? 'loaded' : 'not loaded',
        ),
        sprintf(
            'Fixture: %s rows (%s unique valid, %s duplicate valid, %s empty, %s invalid, %s simple-shape-only)',
            number_format($summary['fixture']['total']),
            number_format($summary['fixture']['unique_valid']),
            number_format($summary['fixture']['duplicate_valid']),
            number_format($summary['fixture']['empty']),
            number_format($summary['fixture']['invalid']),
            number_format($summary['fixture']['simple_shape_only']),
        ),
        sprintf(
            'Protocol: %d warmup(s), %d measured run(s), isolated processes, rotating order',
            $summary['protocol']['warmups'],
            $summary['protocol']['iterations'],
        ),
        '',
        sprintf('%-27s %15s %23s %12s', 'Mode', 'Median time', 'Median peak delta', 'Output rows'),
        str_repeat('-', 82),
    ];

    foreach (['baseline', 'set', 'shape'] as $mode) {
        $result = $summary['results'][$mode];
        $lines[] = sprintf(
            '%-27s %12.6f s %23s %12s',
            $result['label'],
            $result['elapsed_seconds']['median'],
            formatBytes($result['peak_delta_bytes']['median']),
            number_format($result['output_rows']),
        );
        $lines[] = sprintf(
            '%-27s %5.6f–%.6f s %12s–%s',
            '  range',
            $result['elapsed_seconds']['min'],
            $result['elapsed_seconds']['max'],
            formatBytes($result['peak_delta_bytes']['min']),
            formatBytes($result['peak_delta_bytes']['max']),
        );
    }

    $lines[] = '';
    $lines[] = 'Baseline and set output are equivalent. Simple-shape output is deliberately not equivalent.';

    return implode(PHP_EOL, $lines) . PHP_EOL;
}

function formatBytes(float|int $bytes): string
{
    $units = ['B', 'KiB', 'MiB', 'GiB'];
    $value = (float) $bytes;
    $unit = 0;

    while ($value >= 1024 && $unit < count($units) - 1) {
        $value /= 1024;
        $unit++;
    }

    return sprintf($unit === 0 ? '%.0f %s' : '%.2f %s', $value, $units[$unit]);
}
