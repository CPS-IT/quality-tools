TypoScript Lint
===============

TypoScript Lint analyzes TypoScript files for syntax errors and coding standard
violations. This package provides a qt command and a shipped configuration that can
also be used with the tool directly.

## Quick Start

```shell
# Analyze the TypoScript files below the configured scan paths
$ vendor/bin/qt lint:typoscript

# Analyze a specific directory
$ vendor/bin/qt lint:typoscript --path packages/my-extension/Configuration/TypoScript/
```

## qt Command Usage

### Default Behavior

```shell
$ vendor/bin/qt lint:typoscript
Analyzing 2 configured paths:
  [1] /path/to/project/config/system
  [2] /path/to/project/packages

[TypoScript Lint output follows...]
```

This command:
- Uses the shipped `typoscript-lint.yml` (or a project configuration file, see below)
- Passes the `paths.scan` entries to TypoScript Lint, by default `packages/` and
  `config/system/` (see [Paths Section](../configuration/reference.md#paths-section))
- Lints all `*.typoscript` and `*.tsconfig` files below these paths, as set by
  `filePatterns` in the configuration file
- Applies `paths.exclude` by leaving the excluded directories out

The `paths` list in `typoscript-lint.yml` is only used if qt passes no paths, i.e.
if none of the default scan paths exists. qt then prints "Using default path
discovery". `config/sites/` is not scanned by default; add it to `paths.scan` or
`tools.typoscript-lint.paths.scan` if needed.

### Custom Path Analysis

Target a specific directory with the `--path` option:

```shell
# Analyze a specific extension
$ vendor/bin/qt lint:typoscript --path packages/my-extension/Configuration/TypoScript/

# Analyze the files of a site configuration
$ vendor/bin/qt lint:typoscript --path config/sites/default/
```

When using `--path`:
- The path must be an existing directory, otherwise qt stops with an error
- Only files in the specified directory are analyzed

### Configuration Override

Use a custom configuration file:

```shell
$ vendor/bin/qt lint:typoscript --config path/to/custom-typoscript-lint.yml
```

## Direct Tool Usage

For CI/CD integration or options that qt does not pass, use typoscript-lint directly.

### Default Configuration

Without path arguments, the tool uses the `paths` of the configuration file:

```shell
$ vendor/bin/typoscript-lint -c vendor/cpsit/quality-tools/config/typoscript-lint.yml
```

### Custom Path as Positional Argument

```shell
$ vendor/bin/typoscript-lint \
  -c vendor/cpsit/quality-tools/config/typoscript-lint.yml \
  packages/my-extension/Configuration/TypoScript/
```

### Multiple Paths

```shell
$ vendor/bin/typoscript-lint \
  -c vendor/cpsit/quality-tools/config/typoscript-lint.yml \
  packages/extension-1/Configuration/TypoScript/ \
  packages/extension-2/Configuration/TypoScript/
```

### Output Formats

Control output format and destination. Supported formats are `compact` (default),
`text`/`txt`, `checkstyle`/`xml` and `gcc`:

```shell
# Checkstyle XML format
$ vendor/bin/typoscript-lint \
  -c vendor/cpsit/quality-tools/config/typoscript-lint.yml \
  --format checkstyle \
  --output report.xml

# GCC-style format
$ vendor/bin/typoscript-lint \
  -c vendor/cpsit/quality-tools/config/typoscript-lint.yml \
  --format gcc
```

## Configuration

The shipped `typoscript-lint.yml`:

### Paths and File Patterns

```yaml
paths:
  - packages/**/Configuration/TypoScript
  - packages/**/Configuration/TSconfig
filePatterns:
  - "*.typoscript"
  - "*.tsconfig"
```

The `paths` apply when typoscript-lint runs without path arguments (see above).
The `filePatterns` always apply.

### Quality Rules

| Rule | Purpose |
|------|---------|
| **Indentation** | Enforces 2-space indentation, including conditions |
| **DeadCode** | Detects commented-out code |
| **OperatorWhitespace** | Ensures proper spacing around operators |
| **RepeatingRValue** | Detects values that are repeated in several assignments |
| **DuplicateAssignment** | Detects assignments that are overwritten later |
| **EmptySection** | Identifies empty TypoScript sections |
| **NestingConsistency** | Suggests nesting statements with a common path prefix |

### Allowed Exceptions

```yaml
sniffs:
  - class: RepeatingRValue
    parameters:
      allowedRightValues:
        - "TYPO3\\CMS\\Frontend\\DataProcessing\\DatabaseQueryProcessor"
```

## Common Use Cases

### Extension Development

```shell
# Using the qt command
$ vendor/bin/qt lint:typoscript --path packages/my-extension/Configuration/TypoScript/

# Using the tool directly
$ vendor/bin/typoscript-lint \
  -c vendor/cpsit/quality-tools/config/typoscript-lint.yml \
  packages/my-extension/Configuration/TypoScript/
```

### Project-wide Analysis

```shell
# Using the qt command (recommended)
$ vendor/bin/qt lint:typoscript

# Using the tool directly
$ vendor/bin/typoscript-lint -c vendor/cpsit/quality-tools/config/typoscript-lint.yml
```

### CI/CD Integration

```shell
# Exit with an error code on warnings
$ vendor/bin/typoscript-lint \
  -c vendor/cpsit/quality-tools/config/typoscript-lint.yml \
  --fail-on-warnings
```

### Custom Configuration

Create a project-specific configuration and pass it with `--config`:

```yaml
# project-typoscript-lint.yml
paths:
  - packages/**/Configuration/TypoScript
  - config/sites/**/
filePatterns:
  - "*.typoscript"
  - "*.tsconfig"
  - "*.txt"  # Legacy TypoScript files
sniffs:
  - class: Indentation
    parameters:
      useSpaces: true
      indentPerLevel: 4  # Custom indentation
      indentConditions: true
```

## Troubleshooting

### Path Not Found

```shell
# Verify the path exists
$ ls -la packages/my-extension/Configuration/TypoScript/

# Use an absolute path if the relative path fails
$ vendor/bin/qt lint:typoscript --path $(pwd)/packages/my-extension/Configuration/TypoScript/
```

### No Files Found

If no TypoScript files are found:

- Check the paths listed at the start of the qt output
- Verify file extensions match the configuration (`.typoscript`, `.tsconfig`)
- Use the tool directly with a specific path to test discovery

How qt finds the project root is described in
[Project Detection](../project-detection.md).

### Configuration Issues

```shell
# Test with verbose output
$ vendor/bin/typoscript-lint \
  -c vendor/cpsit/quality-tools/config/typoscript-lint.yml \
  -v
```
