TYPO3 Fractor
=============

TYPO3 Fractor modernizes non-PHP files of TYPO3 projects. The shipped rule sets
contain rules for TypoScript, FlexForm XML, Fluid templates, YAML and `.htaccess`
files. qt runs Fractor with a memory limit that it estimates from the size of the
analysed code.

## CLI Command Usage (Recommended)

### Lint Command (Analysis Only)

Runs Fractor with `--dry-run`:

```shell
$ vendor/bin/qt lint:fractor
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
  Tool-specific memory: 256M

Pre-validating YAML files across all target paths...
  Validating YAML files in: /path/to/project/config/system
  Validating YAML files in: /path/to/project/packages
All YAML files validated successfully across all paths

[Fractor output follows...]
```

### Fix Command (Apply Changes)

```shell
$ vendor/bin/qt fix:fractor
```

The output before the run is the same as for the lint command.

The "Tool-specific memory" value is passed to Fractor as PHP `memory_limit`.
Before the run, qt checks the YAML files in the target paths and reports how many
of them cannot be parsed.

By default qt processes the `paths.scan` entries, which are `packages/` and
`config/system/` unless configured otherwise. `config/sites/` is not included;
add it with `tools.fractor.paths.scan` if needed. See
[Paths Section](../configuration/reference.md#paths-section).

### CLI Options

```shell
# Basic analysis
vendor/bin/qt lint:fractor

# Apply fixes
vendor/bin/qt fix:fractor

# Custom path (must be an existing directory)
vendor/bin/qt lint:fractor --path=./custom/extension

# Custom Fractor configuration file
vendor/bin/qt lint:fractor --config=fractor.php

# Hide the optimization profile and skip the YAML pre-check
vendor/bin/qt lint:fractor --no-optimization
```

`--no-optimization` hides the optimization profile and skips the YAML pre-check.
The calculated memory limit is still applied. The Fractor commands have no
`--memory-limit` option.

### TYPO3 Version

`tools.fractor.level` selects the shipped configuration when no `--config` is given:

```yaml
quality-tools:
  tools:
    fractor:
      level: "typo3-13"   # config/fractor-typo3-13.php
```

Allowed values are `typo3-13` and `typo3-14`; the default is `typo3-14`.

## Direct Tool Usage (Alternative)

### Default Configuration (Analysis Only)

```shell
$ app/vendor/bin/fractor process --dry-run -c app/vendor/cpsit/quality-tools/config/fractor.php
```

Run directly, the shipped configuration processes `config/sites/` and `packages/`
of the root package. `config/fractor.php` uses the TYPO3 v14 rules.

**Note**: Direct usage does not set a calculated memory limit.

### Apply Fixes (Direct Usage)

```shell
$ app/vendor/bin/fractor process -c app/vendor/cpsit/quality-tools/config/fractor.php
```

## Memory Limit

qt estimates the memory limit from the number and complexity of the files in the
analysed paths. For Fractor the multiplier is 0.8, which gives a minimum of 256M
and a maximum of 2048M. The calculation is described in
[Memory Calculation](../optimization.md#memory-calculation).

## Troubleshooting

### Memory Issues

The qt commands for Fractor have no option to set the memory limit. If the
calculated limit is not sufficient, process a smaller directory or run Fractor
directly with a higher limit:

```shell
# Process a specific directory
vendor/bin/qt fix:fractor --path=./config/sites/mysite

# Run directly with a higher memory limit
php -d memory_limit=1024M app/vendor/bin/fractor process \
  -c app/vendor/cpsit/quality-tools/config/fractor.php
```

### Unexpected Paths or No Files Found

The first lines of the output list the processed paths. If they are not what you
expect, check `paths.scan` and `tools.fractor.paths` in `.quality-tools.yaml` or
pass `--path`:

```shell
vendor/bin/qt lint:fractor --path=./packages/my-extension/Configuration/TypoScript
```

Fractor processes TypoScript files with the extensions `.typoscript`, `.tsconfig`
and `.ts`.

How qt finds the project root is described in
[Project Detection](../project-detection.md).

### Invalid YAML Files

The YAML pre-check reports files that cannot be parsed ("Found N problematic YAML
files across all paths"). Fix or exclude these files with `paths.exclude` if
Fractor fails on them.
