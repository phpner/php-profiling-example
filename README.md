# PHP Profiling Example — from “slow” to “fast”

Example showing step-by-step optimization of PHP code with Xdebug profiling.

## Structure
```
php-profiling-example/
  examples/
    emails/
      before.php
      after-step1.php
      after-step2.php
      after-step3.php
  profiles/
    xdebug/
      .gitkeep
```

## Quick start
1) Install PHP 8.x with Xdebug 3.x
2) Enable profiling for CLI:
```ini
zend_extension=xdebug
xdebug.mode=profile
xdebug.output_dir=./profiles/xdebug
xdebug.start_with_request=yes
```
3) Run scripts from `examples/emails/` and compare performance.
