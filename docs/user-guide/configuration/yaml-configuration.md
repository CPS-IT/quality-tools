# YAML Configuration Guide

This guide walks you through setting up and using the YAML configuration file of CPSIT Quality Tools.

## Overview

One YAML file configures the scan paths and the most important options of all quality tools, so that you do not need to maintain a separate configuration file for each tool. It offers:

- **Central path configuration**: One list of scan and exclude paths for all tools
- **Environment variables**: Placeholders such as `${PHPSTAN_LEVEL:-6}` for a selected set of variables
- **Project templates**: `config:init` creates a starting file for common project types
- **Schema validation**: Invalid keys and values are reported when the file is loaded
- **Configuration hierarchy**: Settings from several files are merged

The full list of keys, their types and defaults is in the [Configuration Reference](reference.md).

## Getting Started

### Step 1: Initialize Configuration

Create your first configuration file using one of the available templates:

```bash
# For TYPO3 extensions
vendor/bin/qt config:init --template=typo3-extension

# For TYPO3 site packages
vendor/bin/qt config:init --template=typo3-site-package

# For TYPO3 distributions
vendor/bin/qt config:init --template=typo3-distribution

# For general projects
vendor/bin/qt config:init --template=default
```

This creates a `.quality-tools.yaml` file in your project root.

### Step 2: Customize Your Configuration

Edit the generated `.quality-tools.yaml` file to match your project needs:

```yaml
quality-tools:
  project:
    php_version: "8.3"                    # Target PHP version for Rector

  # Define which directories to analyze
  paths:
    scan:
      - "packages/"
      - "config/system/"
      - "src/"                            # Custom source directory
      - "vendor/cpsit/*/Classes"          # Classes/ of vendor packages
    exclude:
      - "node_modules/"
      - "packages/legacy/*"               # Exclude legacy packages

  # Configure individual tools
  tools:
    rector:
      level: "typo3-13"
      # Optional: Use custom configuration file
      # config_file: "custom/rector.php"

    phpstan:
      level: 6
      memory_limit: "1G"
      # Optional: Use custom configuration file
      # config_file: "config/custom/phpstan.neon"
      paths:
        exclude:
          - "packages/experimental/*"     # Tool-specific exclusions
```

A tool section must not be empty: `php-cs-fixer:` with nothing but comments below it is `null` in YAML and fails the validation. Leave such a section out.

The schema accepts some more keys that currently have no effect on the tool runs: `project.name`, `project.typo3_version`, `tools.<tool>.enabled`, the `output` and `performance` sections, `tools.rector.dry_run`, `tools.php-cs-fixer.preset`, `tools.php-cs-fixer.cache` and the `indentation` options of Fractor and TypoScript Lint. See the [Configuration Reference](reference.md) for details.

### Step 3: Validate Your Configuration

Check that your configuration is valid:

```bash
vendor/bin/qt config:validate
```

The command validates the configuration against the schema, warns about deprecated path options and checks that the `config_file` entries exist. If there are any issues, it shows the error messages.

### Step 4: View Resolved Configuration

See the configuration after merging all sources:

```bash
# View as YAML
vendor/bin/qt config:show

# View as JSON
vendor/bin/qt config:show --format=json

# Also list the configuration sources (verbose)
vendor/bin/qt config:show -v
```

### Step 5: Run Quality Tools

With your configuration in place, run the quality tools:

```bash
# Run analysis tools
vendor/bin/qt lint:rector
vendor/bin/qt lint:phpstan
vendor/bin/qt lint:php-cs-fixer

# Apply fixes
vendor/bin/qt fix:rector
vendor/bin/qt fix:php-cs-fixer
```

## Configuration Hierarchy

All existing configuration files are read and merged, from lowest to highest priority:

1. **Package Defaults** (built-in)
2. **Global User Config** (`~/.quality-tools.yaml`)
3. **Config Directory** (`config/quality-tools.yaml`, `config/.quality-tools.yaml`, `config/quality-tools.yml`)
4. **Project Config** (`quality-tools.yaml`, `.quality-tools.yaml`, `quality-tools.yml` in the project root)

Merge rules:

- Scalar values (for example `tools.phpstan.level`) of a higher source override those of a lower source.
- Lists (for example `paths.scan`, `paths.exclude`) from all files are combined, duplicates are removed. A project file therefore cannot remove a scan path that the global file adds.
- `paths.scan` is the exception for the package defaults: as soon as any file sets `paths.scan`, the default scan paths (`packages/`, `config/system/`) are no longer used. See [How Scan Paths Are Resolved](reference.md#how-scan-paths-are-resolved).

Command-line options of a tool command, such as `--config`, `--path` or `lint:phpstan --level`, take precedence over the YAML settings for that run. See also [Configuration Hierarchy](reference.md#configuration-hierarchy) in the reference.

### Example: Global User Configuration

Create `~/.quality-tools.yaml` to set defaults for all your projects:

```yaml
quality-tools:
  tools:
    phpstan:
      memory_limit: "2G"
```

### Example: Project-Specific Overrides

Your project's `.quality-tools.yaml` overrides scalar values of the global file:

```yaml
quality-tools:
  tools:
    phpstan:
      level: 4                # Lower level for legacy code
      memory_limit: "512M"    # Overrides the global setting
```

## Advanced Path Configuration

The path configuration allows you to scan custom paths beyond the standard TYPO3 structure. This is useful for monorepos, custom vendor packages, or non-standard project layouts.

`paths.scan` replaces the default scan paths (`packages/`, `config/system/`), so list every directory you want to analyse. The rules for resolving the entries are described in [How Scan Paths Are Resolved](reference.md#how-scan-paths-are-resolved).

### Path Pattern Types

The system supports several types of path patterns. All of them are relative to the project root.

#### 1. Direct Paths
Simple directory or file paths. A directory means everything below it:
```yaml
quality-tools:
  paths:
    scan:
      - "src/"                          # Directory path
      - "app/Classes/"                  # Nested directory
      - "custom-extensions/"            # Custom extension location
```

#### 2. Glob Patterns
Use wildcards to select directories or files. Patterns are expanded with PHP `glob()`:
```yaml
quality-tools:
  paths:
    scan:
      - "packages/*/Classes"            # Classes/ of every package
      - "packages/*/composer.json"      # composer.json of every package
      - "config/sites/*/"               # Every site configuration directory
```

`**` is not recursive in `glob()`: it matches like a single `*`. To scan a directory recursively, list the directory itself (`src/`). A pattern that matches nothing is ignored and a warning names it.

#### 3. Vendor Packages
Vendor packages are scanned with entries that start with `vendor/`, or with vendor namespace entries without the prefix:
```yaml
quality-tools:
  paths:
    scan:
      - "vendor/cpsit/*/Classes"        # Classes/ of the CPSIT vendor packages
      - "mycompany/*/src"               # Same as "vendor/mycompany/*/src"
```

Both forms are resolved in the vendor directory of the project, also if composer.json sets another `vendor-dir` such as `app/vendor`. A namespace entry (`mycompany/*`) applies only if `mycompany` exists in the vendor directory; it then takes precedence over a project directory of the same name.

The default `vendor/` entry of `paths.exclude` does not remove scan paths in the vendor directory.

#### 4. Exclusion Patterns
Use `paths.exclude` for exclusions. Entries are relative to the project root:
```yaml
quality-tools:
  paths:
    exclude:
      - "packages/legacy/*"             # Exclude legacy packages
      - "packages/*/Tests"              # Exclude the tests of all packages
      - "packages/experimental/*"       # Exclude experimental code
```

`paths.exclude` is combined with the default exclude paths. A plain entry such as `Tests/` only excludes `<project root>/Tests`. See [How Exclude Paths Are Applied](reference.md#how-exclude-paths-are-applied).

### Tool-Specific Path Configuration

Override paths for specific tools when they have different requirements. `scan` replaces the global scan paths for that tool, `exclude` is added to `paths.exclude`:

```yaml
quality-tools:
  paths:
    scan:
      - "packages/"
      - "vendor/cpsit/*/Classes"

  tools:
    rector:
      paths:
        scan:
          - "packages/"
          - "scripts/"                  # Include scripts for Rector only

    fractor:
      paths:
        scan:
          - "config/sites/"
          - "fileadmin/templates/"

    phpstan:
      paths:
        exclude:
          - "packages/experimental/*"   # Exclude unstable code from PHPStan
```

A tool without a `paths` section uses the global scan paths.

### Real-World Examples

#### Example 1: Monorepo with Multiple Packages
```yaml
quality-tools:
  paths:
    scan:
      - "apps/*/src"                    # Multiple apps
      - "libs/*/Classes"                # Shared libraries
      - "packages/"                     # Custom packages
      - "vendor/company/*/Classes"      # Company-specific packages

    exclude:
      - "apps/*/Tests"                  # Exclude app tests
      - "libs/legacy/*"                 # Exclude legacy libraries
      - "packages/deprecated/*"         # Exclude deprecated packages
```

#### Example 2: Legacy Project Migration
```yaml
quality-tools:
  paths:
    scan:
      - "legacy/"                       # Legacy code to modernize
      - "migration/src/"                # Migration utilities

    exclude:
      - "legacy/deprecated/*"           # Skip deprecated legacy code

  tools:
    phpstan:
      paths:
        exclude:
          - "legacy/broken/*"           # PHPStan skips broken legacy code
```

### Deprecated Path Options

The options `paths.additional`, `paths.exclude_patterns`, `paths.tool_overrides` and `tools.<tool>.paths.additional` have never had an effect. They are deprecated and will be removed in 15.0. Use `paths.scan`, `paths.exclude` and `tools.<tool>.paths` instead. See [Deprecated Options](reference.md#deprecated-options).

### Path Resolution

The path scanner caches resolved paths, removes duplicate paths and drops entries that do not exist.

### Path Resolution Debugging

```bash
# Show the merged configuration, including the configured scan entries
vendor/bin/qt config:show -v

# The tool commands list the resolved paths before they run
vendor/bin/qt lint:rector
```

### Best Practices

1. **Start Simple**: Begin with basic paths and add complexity as needed
2. **Use Glob Patterns**: Prefer patterns such as `packages/*/Classes` over long lists of explicit paths
3. **Exclude Unnecessary Code**: Use exclusions to reduce the amount of analysed code
4. **Tool-Specific Paths**: Configure paths per tool where the tools need different input
5. **Check Path Resolution**: Compare the paths listed by the tool commands with your expectations

## Working with Environment Variables

Placeholders for environment variables make a configuration usable in different environments. Only the variables listed in [Allowed Variables](environment-variables.md#allowed-variables) are read. Leave placeholders for numbers unquoted, so that YAML reads them as numbers:

```yaml
quality-tools:
  project:
    php_version: "${PHP_VERSION:-8.3}"

  tools:
    phpstan:
      level: ${PHPSTAN_LEVEL:-6}
      memory_limit: "${PHPSTAN_MEMORY:-1G}"
```

```bash
# Development
export PHPSTAN_LEVEL="5"
export PHPSTAN_MEMORY="512M"

# CI
export PHPSTAN_LEVEL="8"
export PHPSTAN_MEMORY="2G"
```

See the [Environment Variables Guide](environment-variables.md) for the exact rules.

## Common Configuration Patterns

### Pattern 1: Extension Development

Configuration for TYPO3 extension development:

```yaml
quality-tools:
  project:
    php_version: "8.3"

  paths:
    scan:
      - "Classes/"
      - "Configuration/"
      - "Tests/"
    exclude:
      - ".build/"
      - "Documentation/"

  tools:
    rector:
      level: "typo3-13"

    phpstan:
      level: 8  # Strict analysis for extensions
      memory_limit: "512M"
```

`Tests/` is in the default exclude paths. It is analysed here anyway, because a scan path is not removed by an exclude entry that contains it.

### Pattern 2: Site Package Development

Configuration for TYPO3 site packages:

```yaml
quality-tools:
  project:
    php_version: "8.3"

  paths:
    scan:
      - "packages/"
      - "config/"

  tools:
    rector:
      level: "typo3-13"

    fractor:
      level: "typo3-13"

    phpstan:
      level: 6
      memory_limit: "1G"
```

### Pattern 3: Large Distribution

Configuration for large TYPO3 distributions:

```yaml
quality-tools:
  project:
    php_version: "8.3"

  paths:
    scan:
      - "packages/"
      - "config/system/"
      - "config/sites/"
    exclude:
      - "node_modules/"
      - ".build/"

  tools:
    rector:
      level: "typo3-13"

    phpstan:
      level: 5  # Moderate level for large codebase
      memory_limit: "2G"  # More memory for large projects
```

### Pattern 4: CI/CD Configuration

```yaml
quality-tools:
  tools:
    phpstan:
      level: ${PHPSTAN_LEVEL:-8}
      memory_limit: "${PHPSTAN_MEMORY:-2G}"
```

Use the `lint:` commands in CI; they do not change files.

## Troubleshooting

### Common Issues

1. **Configuration file not found**
   ```bash
   # Check current directory
   ls -la .quality-tools.yaml

   # Initialize if missing
   vendor/bin/qt config:init
   ```

2. **Validation errors**
   ```bash
   # Check validation
   vendor/bin/qt config:validate

   # Show merged config and its sources
   vendor/bin/qt config:show -v
   ```

3. **Environment variables not working**
   ```bash
   # Check that the variable is exported
   echo $PHPSTAN_LEVEL

   # Check the substituted value
   vendor/bin/qt config:show | grep -A5 "phpstan:"
   ```
   Check also that the variable is in the list of [Allowed Variables](environment-variables.md#allowed-variables).

### Getting Help

- Check the [Configuration Reference](reference.md) for all available options
- See the [Migration Guide](migration.md) for converting existing configurations
- Review [Environment Variables](environment-variables.md) for the placeholder rules

## Next Steps

- [Explore all configuration options](reference.md)
- [Learn about project templates](templates.md)
- [Set up environment-specific configurations](environment-variables.md)
- [Migrate from existing tool configs](migration.md)
