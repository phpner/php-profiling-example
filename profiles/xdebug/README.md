# Xdebug profile output

Cachegrind output can be large and varies by PHP/Xdebug version and machine, so generated profiles are ignored by Git.

Use Xdebug 3 with an explicit trigger:

```ini
xdebug.mode=profile
xdebug.start_with_request=trigger
xdebug.output_dir=/tmp/xdebug
```

Make sure the output directory exists and is writable, then profile one mode:

```bash
XDEBUG_TRIGGER=1 php examples/emails/run.php baseline
```

Use profiling to find candidates. Record final benchmark numbers with Xdebug disabled:

```bash
XDEBUG_MODE=off composer bench:record
```
