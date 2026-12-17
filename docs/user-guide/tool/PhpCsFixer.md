PHP CS Fixer
=============

PHP CS Fixer with the TYPO3 coding standards and a memory limit that qt estimates
from the size of the analysed code.

## CLI Command Usage (Recommended)

### Lint Command (Analysis Only)

Runs PHP CS Fixer with `--dry-run --diff`:

```shell
$ vendor/bin/qt lint:php-cs-fixer
Analyzing 2 configured paths:
  [1] /path/to/project/config/system
  [2] /path/to/project/packages
Aggregated Project Analysis (across all paths):
  Total project size: small (2 files, 9 lines)
  Total PHP files: 1 (combined complexity score: 4)
Optimization Profile (based on total workload):
  Memory limit: 256M
  Parallel processing: disabled
  Progress indicator: disabled
  Tool-specific memory: 256M

[PHP CS Fixer output follows...]
```

### Fix Command (Apply Changes)

```shell
$ vendor/bin/qt fix:php-cs-fixer
```

The output before the run is the same as for the lint command.

The "Tool-specific memory" value is passed to PHP CS Fixer as PHP `memory_limit`.
The other lines of the optimization profile are informational; qt does not pass
parallel or progress settings to PHP CS Fixer.

By default qt processes the `paths.scan` entries, which are `packages/` and
`config/system/` unless configured otherwise. See
[Paths Section](../configuration/reference.md#paths-section).

### CLI Options

```shell
# Basic analysis
vendor/bin/qt lint:php-cs-fixer

# Apply fixes
vendor/bin/qt fix:php-cs-fixer

# Custom path (must be an existing directory)
vendor/bin/qt lint:php-cs-fixer --path=./custom/extension

# Custom PHP CS Fixer configuration file
vendor/bin/qt lint:php-cs-fixer --config=.php-cs-fixer.php

# Hide the optimization profile
vendor/bin/qt lint:php-cs-fixer --no-optimization
```

`--no-optimization` only hides the optimization profile and prints
"Optimization disabled by --no-optimization flag" instead. The calculated memory
limit is still applied. The PHP CS Fixer commands have no `--memory-limit` option.

## Direct Tool Usage (Alternative)

### Default Configuration (Analysis Only)

```shell
$ app/vendor/bin/php-cs-fixer fix --dry-run --config=app/vendor/cpsit/quality-tools/config/php-cs-fixer.php
```

Run directly, the shipped configuration processes `config/system/` and `packages/`
of the root package.

**Note**: Direct usage does not set a calculated memory limit.

### Apply Fixes (Direct Usage)

```shell
$ app/vendor/bin/php-cs-fixer fix --config=app/vendor/cpsit/quality-tools/config/php-cs-fixer.php
```

## Memory Limit

qt estimates the memory limit from the number and complexity of the files in the
analysed paths. For PHP CS Fixer the multiplier is 1.0, which gives a minimum of
256M and a maximum of 2048M. The calculation is described in
[Memory Calculation](../optimization.md#memory-calculation).

## Troubleshooting

### Memory Issues

The qt commands for PHP CS Fixer have no option to set the memory limit. If the
calculated limit is not sufficient, process a smaller directory or run PHP CS Fixer
directly with a higher limit:

```shell
# Process a specific directory
vendor/bin/qt fix:php-cs-fixer --path=./packages/specific-extension

# Run directly with a higher memory limit
php -d memory_limit=2048M app/vendor/bin/php-cs-fixer fix \
  --config=app/vendor/cpsit/quality-tools/config/php-cs-fixer.php
```

### Unexpected Paths or No Files Found

The first lines of the output list the processed paths. If they are not what you
expect, check `paths.scan` in `.quality-tools.yaml` or pass `--path`:

```shell
vendor/bin/qt lint:php-cs-fixer --path=./src
```

How qt finds the project root is described in
[Project Detection](../project-detection.md).
