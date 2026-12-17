PHPStan
=======

PHPStan static analysis with a memory limit that qt estimates from the size of the analysed code.

## CLI Command Usage (Recommended)

### Lint Command

```shell
$ vendor/bin/qt lint:phpstan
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
  Tool-specific memory: 307M

[PHPStan output follows...]
```

The value passed to PHPStan as `--memory-limit` is the "Tool-specific memory" line.
The other lines of the optimization profile are informational; qt does not pass
parallel or progress settings to PHPStan, so PHPStan's own settings apply.

By default qt analyses the `paths.scan` entries, which are `packages/` and
`config/system/` unless configured otherwise. See
[Paths Section](../configuration/reference.md#paths-section).

### CLI Options

```shell
# Basic usage
vendor/bin/qt lint:phpstan

# Custom analysis level (overrides tools.phpstan.level and the level in the neon file)
vendor/bin/qt lint:phpstan --level=8

# Custom memory limit (overrides tools.phpstan.memory_limit and the calculated value)
vendor/bin/qt lint:phpstan --memory-limit=1024M

# Custom path (must be an existing directory)
vendor/bin/qt lint:phpstan --path=./custom/extension

# Custom PHPStan configuration file
vendor/bin/qt lint:phpstan --config=phpstan.neon

# Hide the optimization profile
vendor/bin/qt lint:phpstan --no-optimization
```

`--no-optimization` only hides the optimization profile and prints
"Optimization disabled by --no-optimization flag" instead. The calculated memory
limit is still passed to PHPStan. To set the limit yourself, use `--memory-limit`
or `tools.phpstan.memory_limit`.

## Direct Tool Usage (Alternative)

### Default Configuration

The shipped `phpstan.neon` analyses `packages/` and `config/system/` below the
directory PHPStan is run from, at level 6:

```shell
$ app/vendor/bin/phpstan analyse -c app/vendor/cpsit/quality-tools/config/phpstan.neon
```

**Note**: Direct usage does not set a calculated memory limit.

### Custom Path (Direct Usage)

Scan a specific directory with direct tool usage:
```shell
$ app/vendor/bin/phpstan analyse -c phpstan.neon \
  ./<path to extension>
```

### Custom Level (Direct Usage)

Use a custom analysis level with direct tool usage:
```shell
$ app/vendor/bin/phpstan analyse \
  -c app/vendor/cpsit/quality-tools/config/phpstan.neon \
  --level=2
```

## Memory Limit

qt estimates the memory limit from the number and complexity of the files in the
analysed paths. For PHPStan the estimate is multiplied by 1.2, which gives a minimum
of 307M and a maximum of 2048M. If qt passes no paths, the estimate uses the
`parameters.paths` of the PHPStan configuration. The calculation is described in
[Memory Calculation](../optimization.md#memory-calculation).

## Troubleshooting

### Memory Issues

If PHPStan runs out of memory, set the limit explicitly:

```shell
vendor/bin/qt lint:phpstan --memory-limit=2048M
```

or in `.quality-tools.yaml`:

```yaml
quality-tools:
  tools:
    phpstan:
      memory_limit: "2048M"
```

### Unexpected Paths or Project Root

The first lines of the output list the analysed paths. If they are not what you
expect, check `paths.scan` in `.quality-tools.yaml` or pass `--path`. How qt finds
the project root is described in [Project Detection](../project-detection.md).

### Analysis Level Issues

```shell
# Start with a lower level for large projects
vendor/bin/qt lint:phpstan --level=2

# Gradually increase the level as issues are resolved
vendor/bin/qt lint:phpstan --level=6  # Default level
vendor/bin/qt lint:phpstan --level=8  # Strict analysis
```
