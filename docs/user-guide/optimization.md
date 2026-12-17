# Resource Optimization

Before the commands `lint:phpstan`, `lint:rector`, `fix:rector`,
`lint:php-cs-fixer`, `fix:php-cs-fixer`, `lint:fractor` and `fix:fractor` start
their tool, qt counts the files in the target paths and calculates a memory
limit for the tool. This guide describes how the calculation works and how to
override it.

## Target Paths

The files are counted in the paths qt passes to the tool. These are the
entries of `paths.scan` (default: `packages/` and `config/system/`), or the
path given with `--path`. If none of the scan paths exists, Rector, Fractor and
PHP CS Fixer get the project root, and PHPStan uses the paths of its own
configuration. See [Configuration Reference](configuration/reference.md) for
the path options.

```bash
# Analyze a specific path
vendor/bin/qt lint:phpstan --path=./custom/extension
```

While counting, qt skips files below `vendor/`, `node_modules/`, `.git/`,
`.ddev/`, `var/`, `public/`, `web/`, `cache/`, `temp/`, `tmp/`, `logs/`,
`log/`, `.cache/` and `.tmp/` relative to each target path.

## Output

Before the tool runs, qt prints the target paths, the file counts and the
calculated values, for example for a path with 150 PHP files:

```
$ vendor/bin/qt lint:phpstan
Analyzing 1 configured paths:
  [1] /path/to/project/packages
Aggregated Project Analysis (across all paths):
  Total project size: medium (150 files, 450 lines)
  Total PHP files: 150 (combined complexity score: 1050)
Optimization Profile (based on total workload):
  Memory limit: 308M
  Parallel processing: enabled
  Progress indicator: disabled
  Tool-specific memory: 370M
```

The output is the same with and without `-v`. "Memory limit" is the base value
before the tool multiplier; "Tool-specific memory" is the limit passed to the
tool. For large projects, qt may add a "Recommendations:" list.

## Memory Calculation

The memory limit is calculated from the files in the target paths:

```
base = clamp(128 + 0.5 * php_files
                 + 0.1 * (average_complexity * php_files)
                 + 0.1 * (yaml_files + json_files + xml_files + typoscript_files),
             256, 2048)                                   (MB)

tool_limit = clamp(base * multiplier, 256, 2048)          (MB)
```

- `average_complexity` is a rough per-file count of keywords such as `if`,
  `foreach`, `catch`, `function` and `class`.
- Other files (templates, assets and so on) are counted for the project size,
  but do not add to the memory limit.

Tool multipliers and the resulting minimum limits:

| Tool         | Multiplier | Minimum | Maximum |
|--------------|-----------:|--------:|--------:|
| PHPStan      | 1.2        | 307M    | 2048M   |
| PHP CS Fixer | 1.0        | 256M    | 2048M   |
| Rector       | 1.5        | 384M    | 2048M   |
| Fractor      | 0.8        | 256M    | 2048M   |

PHPStan gets the limit as `--memory-limit`. Rector, PHP CS Fixer and Fractor
are started with `php -d memory_limit=<limit>`. TypoScript Lint and Composer
Normalize get no memory limit from qt.

If qt passes no paths to PHPStan, because only the default scan paths apply and
none of them exists, the estimate uses `parameters.paths` of the PHPStan
configuration, read with `phpstan dump-parameters`.

### Project Size

The project size in the output is a label based on the total number of files:

| Label      | Files        |
|------------|--------------|
| small      | < 100        |
| medium     | 100 - 999    |
| large      | 1000 - 4999  |
| enterprise | 5000 or more |

The label does not change the memory limit.

### Parallel Processing and Progress Indicator

The lines "Parallel processing" and "Progress indicator" are information only.
qt does not pass any parallel, cache or progress option to the tools; the
tools use their own defaults and configuration. "Parallel processing" shows
"enabled" for PHPStan and PHP CS Fixer from 100 files on, and "not supported
by this tool" for Rector and Fractor. "Progress indicator" shows "enabled"
from 500 files on.

### --no-optimization

With `--no-optimization`, qt replaces the "Optimization Profile" block with:

```
Optimization disabled by --no-optimization flag
```

The calculated memory limit is still passed to the tool. For Fractor, the
option also skips the YAML check qt runs before Fractor.

### Overriding the Memory Limit

The memory limit can only be overridden for PHPStan, either on the command line
or in the configuration file. The command line option takes precedence.

```bash
vendor/bin/qt lint:phpstan --memory-limit=1024M
vendor/bin/qt lint:phpstan --level=8 --memory-limit=1536M
```

```yaml
quality-tools:
  tools:
    phpstan:
      memory_limit: "2G"
```

For Rector, PHP CS Fixer and Fractor there is no override; to lower the memory
use, reduce the target paths with `--path` or `paths.scan`.

## Troubleshooting

**Memory exhausted in PHPStan:** set a higher limit with `--memory-limit` or
`tools.phpstan.memory_limit`.

**Memory exhausted in Rector, PHP CS Fixer or Fractor:** run the tool on
smaller parts of the project with `--path`.

**Unexpected file counts:** check the "Analyzing N configured paths" list in
the output. It shows which paths were counted and passed to the tool.
