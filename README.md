# PHP Profiling Example

Reproducible code for the article [PHP Profiling: What the Numbers Actually Tell Us](https://dev.to/phpner/php-profiling-from-problem-to-solution-with-metrics-2epf).

The example normalizes, validates, and deduplicates email addresses in three ways:

| Mode | Deduplication | Validation | Comparable? |
| --- | --- | --- | --- |
| `baseline` | collect, then `array_unique()` | `FILTER_VALIDATE_EMAIL` | reference |
| `set` | associative-array set | `FILTER_VALIDATE_EMAIL` | yes, identical output is verified |
| `shape` | associative-array set | simple regex | no, deliberately looser validation |

Only `baseline` and `set` are behaviorally equivalent. The `shape` mode is included to demonstrate why a faster implementation is not automatically a valid optimization.

## Requirements and installation

- PHP 8.2 or newer
- Composer
- Xdebug 3 only when collecting a profile

```bash
composer install
```

## Fixture

The deterministic default fixture contains 200,000 interleaved rows:

| Category | Rows | Share |
| --- | ---: | ---: |
| unique valid addresses | 100,000 | 50% |
| duplicate valid addresses | 40,000 | 20% |
| empty values | 20,000 | 10% |
| invalid values | 20,000 | 10% |
| accepted only by the simple shape check | 20,000 | 10% |

This mix makes both validation and deduplication do observable work. Fixture creation is excluded from the reported time and incremental peak-memory measurements.

## Run one implementation

```bash
php examples/emails/run.php baseline
php examples/emails/run.php set
php examples/emails/run.php shape
```

An optional second argument changes the row count. It must be at least 10 and divisible by 10:

```bash
php examples/emails/run.php set 10000
```

## Run the benchmark

```bash
XDEBUG_MODE=off composer bench
```

The runner performs one warmup and ten measured runs per mode. Every sample runs in a fresh PHP process, and mode order rotates between iterations. It reports medians and ranges instead of treating one run as a stable result.

To replace the checked-in result files with measurements from the current machine:

```bash
XDEBUG_MODE=off composer bench:record
```

The runner refuses to finish if `baseline` and `set` differ by output count or SHA-256 checksum. It also verifies that `shape` remains non-equivalent.

### Recorded result

The checked-in result was recorded on PHP 8.5.9 CLI, Darwin arm64, with OPcache CLI off, JIT disabled, and Xdebug not loaded:

| Mode | Median time | Time range | Median incremental peak | Output rows |
| --- | ---: | ---: | ---: | ---: |
| `baseline` | 0.178650 s | 0.169635–0.183735 s | 24.45 MiB | 100,000 |
| `set` | 0.183060 s | 0.178105–0.189811 s | 11.60 MiB | 100,000 |
| `shape` | 0.039487 s | 0.037182–0.043289 s | 11.60 MiB | 120,000 |

See [`results/benchmark.json`](results/benchmark.json) for every sample and the complete environment metadata. Results from another machine or PHP build should be expected to differ.

## Profile with Xdebug

Profiling is a diagnostic step, not the source of the final benchmark numbers. Configure Xdebug to start only on demand:

```ini
xdebug.mode=profile
xdebug.start_with_request=trigger
xdebug.output_dir=/tmp/xdebug
```

Then profile one mode:

```bash
XDEBUG_TRIGGER=1 php examples/emails/run.php baseline
```

See [`profiles/xdebug/README.md`](profiles/xdebug/README.md) for details. Generated Cachegrind files are intentionally ignored because they are large and environment-specific.

## Validation policy matters

The simple regex checks only the broad shape `something@something.something`. It accepts inputs that `FILTER_VALIDATE_EMAIL` rejects, such as `.alice@example.com`. Treating it as a drop-in replacement would change application behavior.

If the intended contract is strict validation, compare `baseline` with `set`. If the contract changes, document and test that policy change separately from the performance work.

## Tests

```bash
composer test
```

The tests cover fixture composition, output equivalence, deduplication order, and the intentional validation-policy difference.
