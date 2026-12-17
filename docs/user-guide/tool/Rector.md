TYPO3 Rector
=============

TYPO3 Rector automated code modernization with a memory limit that qt estimates
from the size of the analysed code.

## CLI Command Usage (Recommended)

### Lint Command (Analysis Only)

Runs Rector with `--dry-run`:

```shell
$ vendor/bin/qt lint:rector
Analyzing 2 configured paths:
  [1] /path/to/project/config/system
  [2] /path/to/project/packages
Aggregated Project Analysis (across all paths):
  Total project size: small (2 files, 9 lines)
  Total PHP files: 1 (combined complexity score: 4)
Optimization Profile (based on total workload):
  Memory limit: 256M
  Parallel processing: not supported by this tool
  Progress indicator: disabled
  Tool-specific memory: 384M

[Rector output follows...]
```

### Fix Command (Apply Changes)

```shell
$ vendor/bin/qt fix:rector
```

The output before the run is the same as for the lint command.

The "Tool-specific memory" value is passed to Rector as PHP `memory_limit`. qt does
not change Rector's parallel or cache settings; Rector's own defaults apply.

By default qt processes the `paths.scan` entries, which are `packages/` and
`config/system/` unless configured otherwise. See
[Paths Section](../configuration/reference.md#paths-section).

### CLI Options

```shell
# Basic analysis (uses the configured TYPO3 version target, default: typo3-14)
vendor/bin/qt lint:rector

# Apply fixes
vendor/bin/qt fix:rector

# Custom path (must be an existing directory)
vendor/bin/qt lint:rector --path=./custom/extension

# Hide the optimization profile
vendor/bin/qt lint:rector --no-optimization
```

`--no-optimization` only hides the optimization profile and prints
"Optimization disabled by --no-optimization flag" instead. The calculated memory
limit is still applied. The Rector commands have no `--memory-limit` option.

## TYPO3 Version Targeting

The package ships two versioned Rector configurations:

| Config file                  | TYPO3 target | Rector set              |
|------------------------------|--------------|-------------------------|
| `config/rector-typo3-13.php` | 13.4         | UP_TO_TYPO3_13          |
| `config/rector-typo3-14.php` | 14.x         | UP_TO_TYPO3_14          |

`config/rector.php` is a stable-default alias that currently points to `rector-typo3-14.php`.

### Selecting the version via `.quality-tools.yaml`

The `tools.rector.level` setting controls which versioned config is used when no
explicit `--config` option is given:

```yaml
quality-tools:
  tools:
    rector:
      level: "typo3-13"   # keeps a project on TYPO3 v13 rules
```

```yaml
quality-tools:
  tools:
    rector:
      level: "typo3-14"   # TYPO3 v14 rules (default)
```

The default value is `typo3-14`. Projects that need the v13 rules have to set
`level: "typo3-13"`.

### Targeting a version explicitly via --config

The path given to `--config` is resolved relative to the project root, so point it
to the vendor directory:

```shell
# Analyze against TYPO3 v13 rules
vendor/bin/qt lint:rector --config vendor/cpsit/quality-tools/config/rector-typo3-13.php

# Analyze against TYPO3 v14 rules
vendor/bin/qt lint:rector --config vendor/cpsit/quality-tools/config/rector-typo3-14.php
```

## Direct Tool Usage (Alternative)

### Default Configuration (Analysis Only)

```shell
# Uses the stable-default alias (currently rector-typo3-14.php)
$ app/vendor/bin/rector -c app/vendor/cpsit/quality-tools/config/rector.php --dry-run

# Target TYPO3 v13 explicitly
$ app/vendor/bin/rector -c app/vendor/cpsit/quality-tools/config/rector-typo3-13.php --dry-run

# Target TYPO3 v14 explicitly
$ app/vendor/bin/rector -c app/vendor/cpsit/quality-tools/config/rector-typo3-14.php --dry-run
```

Run directly, the shipped configurations process `config/system/` and `packages/`
of the TYPO3 project.

**Note**: Direct usage does not set a calculated memory limit.

### Apply Fixes (Direct Usage)

```shell
$ app/vendor/bin/rector -c app/vendor/cpsit/quality-tools/config/rector-typo3-13.php
```

## Memory Limit

qt estimates the memory limit from the number and complexity of the files in the
analysed paths. For Rector the multiplier is 1.5, the highest of all tools, which
gives a minimum of 384M and a maximum of 2048M. The calculation is described in
[Memory Calculation](../optimization.md#memory-calculation).

## Troubleshooting

### Memory Issues

The qt commands for Rector have no option to set the memory limit. If the
calculated limit is not sufficient, process a smaller directory or run Rector
directly with a higher limit:

```shell
# Process a specific directory
vendor/bin/qt fix:rector --path=./packages/specific-extension

# Run directly with a higher memory limit
php -d memory_limit=2048M app/vendor/bin/rector \
  -c app/vendor/cpsit/quality-tools/config/rector.php
```

### Cache Issues

Rector caches its results in `rector_cached_files` in the system temp directory.
To clear the cache, run Rector once with `--clear-cache`:

```shell
app/vendor/bin/rector -c app/vendor/cpsit/quality-tools/config/rector.php --clear-cache --dry-run
```

### Unexpected Paths or No Files Found

The first lines of the output list the processed paths. If they are not what you
expect, check `paths.scan` in `.quality-tools.yaml` or pass `--path`:

```shell
vendor/bin/qt lint:rector --path=./src
```

How qt finds the project root is described in
[Project Detection](../project-detection.md).
