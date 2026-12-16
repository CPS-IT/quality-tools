qt - Quality Tools
==================

```
I'm qt;) - I will help you cutify your code.
```


A command-line interface for TYPO3 quality assurance tools. This package provides preconfigured tool configurations that can be used directly, and the `qt` CLI with short commands for common quality assurance tasks.

## Overview

* **Package line:** 14.x targets TYPO3 v14 (see [Version Strategy](#version-strategy))
* **10 tool commands:** 6 lint commands and 4 fix commands
* **Memory limit estimate:** Rector, Fractor, PHPStan and PHP CS Fixer get a memory limit calculated from the size of the scanned paths
* **Configuration hierarchy:** global user configuration, project configuration, command line options
* **YAML configuration:** one `.quality-tools.yaml` for all tools, including the scan and exclude paths

## Installation

### For TYPO3 v14 Projects

```shell
composer require --dev cpsit/quality-tools:^14.0
```

### For TYPO3 v13 Projects

```shell
composer require --dev cpsit/quality-tools:^13.0
```

## Version Strategy

Starting with version 13.0, quality-tools follows TYPO3-aligned versioning:

- **quality-tools 14.x** targets TYPO3 v14 (active development on `main` branch)
- **quality-tools 13.x** targets TYPO3 v13 (bugfix support on `13.x` branch)

This versioning makes it easy to select the right version for your TYPO3 project. See [CHANGELOG.md](CHANGELOG.md) for details.

## Included Quality Tools

| Tool                                              | Description                                            |
|---------------------------------------------------|--------------------------------------------------------|
| [a9f/typo3-fractor][typo3-fractor]                | TYPO3-specific code modernization and refactoring tool |
| [armin/editorconfig-cli][editorconfig-cli]        | Command line tool for EditorConfig validation          |
| [ergebnis/composer-normalize][composer-normalize] | Composer plugin to normalize composer.json files       |
| [helmich/typo3-typoscript-lint][typoscript-lint]  | Linter for TYPO3 TypoScript files                      |
| [phpstan/phpstan][phpstan]                        | Static analysis tool for PHP                           |
| [ssch/typo3-rector][typo3-rector]                 | TYPO3-specific automated code upgrades and refactoring |
| [typo3/coding-standards][coding-standards]        | TYPO3 coding standards and code style tools            |

## Quick Start

### Unified YAML Configuration (Recommended)
Create a centralized configuration file for all quality tools:

```bash
# Initialize configuration with templates
vendor/bin/qt config:init --template=typo3-site-package

# Validate your configuration
vendor/bin/qt config:validate

# View resolved configuration
vendor/bin/qt config:show
```

Example `.quality-tools.yaml`:
```yaml
quality-tools:
  project:
    name: "my-typo3-project"
    php_version: "8.3"

  # Path configuration for flexible scanning
  paths:
    scan:
      - "packages/"
      - "config/system/"
      - "src/"                            # Custom source directory
      - "vendor/cpsit/*/Classes"          # Classes/ of vendor packages
    exclude:
      - "packages/legacy/*"               # Exclude legacy packages
      - "packages/*/Tests"                # Exclude package tests

  tools:
    rector:
      level: "typo3-14"
    phpstan:
      level: 6
      memory_limit: "1G"
```

### CLI Commands
After configuration, run the tools with the `qt` commands:

```bash
# Lint commands (analysis only)
vendor/bin/qt lint:rector          # Rector dry-run analysis
vendor/bin/qt lint:phpstan         # PHPStan static analysis
vendor/bin/qt lint:php-cs-fixer    # PHP CS Fixer analysis
vendor/bin/qt lint:fractor         # Fractor TypoScript analysis
vendor/bin/qt lint:typoscript      # TypoScript Lint validation
vendor/bin/qt lint:composer        # Composer.json validation

# Fix commands (apply changes)
vendor/bin/qt fix:rector           # Apply Rector fixes
vendor/bin/qt fix:php-cs-fixer     # Apply PHP CS Fixer fixes
vendor/bin/qt fix:fractor          # Apply Fractor fixes
vendor/bin/qt fix:composer         # Normalize composer.json

# All commands support --help for options
vendor/bin/qt lint:phpstan --help
```

### Output Before the Tool Runs
The Rector, Fractor, PHPStan and PHP CS Fixer commands print the scanned paths, the size of the scanned files and the memory limit before the tool starts. Example for a small project with the default scan paths:

```
$ vendor/bin/qt lint:phpstan
Analyzing 2 configured paths:
  [1] /path/to/project/config/system
  [2] /path/to/project/packages
Aggregated Project Analysis (across all paths):
  Total project size: small (3 files, 9 lines)
  Total PHP files: 3 (combined complexity score: 12)
Optimization Profile (based on total workload):
  Memory limit: 256M
  Parallel processing: disabled
  Progress indicator: disabled
  Tool-specific memory: 307M

[PHPStan output follows]
```

"Tool-specific memory" is the limit passed to the tool. The other profile lines are informational; qt does not pass parallel or progress settings to the tools.

### Direct Tool Access (Alternative)
You can also run tools directly with full configuration paths:

```bash
# Rector example
app/vendor/bin/rector -c app/vendor/cpsit/quality-tools/config/rector.php --dry-run

# PHPStan example
app/vendor/bin/phpstan analyse -c app/vendor/cpsit/quality-tools/config/phpstan.neon
```


## All Available Commands

### Lint Commands (Analysis Only)
| Command                | Tool            | Description                                                            |
|------------------------|-----------------|------------------------------------------------------------------------|
| `qt lint:rector`       | Rector          | Analyze code for modernization opportunities                           |
| `qt lint:phpstan`      | PHPStan         | Static analysis with configurable levels (`--level`, `--memory-limit`) |
| `qt lint:php-cs-fixer` | PHP CS Fixer    | Check coding standards compliance                                      |
| `qt lint:fractor`      | Fractor         | Analyze TypoScript for modernization                                   |
| `qt lint:typoscript`   | TypoScript Lint | Validate TypoScript syntax and structure                               |
| `qt lint:composer`     | Composer        | Validate composer.json structure                                       |

### Fix Commands (Apply Changes)
| Command               | Tool         | Description                        |
|-----------------------|--------------|------------------------------------|
| `qt fix:rector`       | Rector       | Apply automated code modernization |
| `qt fix:php-cs-fixer` | PHP CS Fixer | Fix coding standards violations    |
| `qt fix:fractor`      | Fractor      | Apply TypoScript modernization     |
| `qt fix:composer`     | Composer     | Normalize composer.json formatting |

### Configuration Commands
| Command              | Description                                          |
|----------------------|------------------------------------------------------|
| `qt config:init`     | Initialize YAML configuration with project templates |
| `qt config:validate` | Validate YAML configuration against schema           |
| `qt config:show`     | Display resolved configuration from all sources      |

## Key Features

### YAML Configuration
- **One file**: `.quality-tools.yaml` in the project root (also `quality-tools.yaml`, `quality-tools.yml` or the same names in `config/`)
- **Configuration hierarchy**: package defaults, global user config (`~/.quality-tools.yaml`), project config, command line options
- **Custom tool configs**: tool configuration files can be set with the `config_file` option
- **Auto-discovery**: tool configuration files such as `phpstan.neon` or `rector.php` in the project root or in `config/` are used instead of the shipped ones
- **Environment variables**: `${VAR}` and `${VAR:-default}` syntax for [allowed variables](docs/user-guide/configuration/environment-variables.md#allowed-variables)
- **JSON Schema validation**: `qt config:validate`
- **Project templates**: `qt config:init --template=...`

### Path Configuration
- **Scan paths**: `paths.scan` replaces the default scan paths `packages/` and `config/system/`
- **Glob entries**: e.g. `packages/*/Classes`
- **Vendor packages**: entries such as `vendor/cpsit/*/Classes` or `cpsit/*` resolve in the detected vendor directory
- **Exclusions**: `paths.exclude`
- **Per tool**: `tools.<tool>.paths.scan` and `tools.<tool>.paths.exclude`

See the [Configuration Reference](docs/user-guide/configuration/reference.md) for details.

### Memory Limit Estimate
Rector, Fractor, PHPStan and PHP CS Fixer get a memory limit calculated from the number and complexity of the files in the scanned paths; see [Memory Calculation](docs/user-guide/optimization.md#memory-calculation). For PHPStan, `--memory-limit` or `tools.phpstan.memory_limit` replaces the calculated value:

```bash
vendor/bin/qt lint:phpstan --memory-limit=1024M
```

`--no-optimization` currently only hides the optimization profile in the output; the calculated memory limit is still passed to the tool.

### Project Integration
- **Project root detection**: the nearest directory with a `composer.json`, see [Project Detection](docs/user-guide/project-detection.md)
- **Custom tool configuration**: `--config` option
- **Custom target path**: `--path` option
- **Exit codes**: the exit code of the tool is returned

## Table of Contents

### User Guide
- [User Guide](docs/user-guide/index.md) - Installing and using the CLI tool
- [Project Planning](docs/plan/index.md) - Planning documentation and known issues

### Developer Guide
- [Developer Guide](docs/developer-guide/index.md) - Developer documentation including architecture, testing, and contribution guidelines
- [Testing Infrastructure](docs/developer-guide/testing.md) - Testing best practices, virtual filesystem, and test isolation

### Configuration Guide
- [YAML Configuration Guide](docs/user-guide/configuration/yaml-configuration.md) - Guide for the YAML configuration
- [Configuration Reference](docs/user-guide/configuration/reference.md) - Reference of the configuration options
- [Migration Guide](docs/user-guide/configuration/migration.md) - Migrating from tool-specific to YAML configuration
- [Environment Variables](docs/user-guide/configuration/environment-variables.md) - Using environment variables in configuration
- [Templates](docs/user-guide/configuration/templates.md) - Project templates

### Tool Configuration
- [Dynamic Resource Optimization](docs/user-guide/optimization.md) - How the memory limit is calculated
- [Fractor](docs/user-guide/tool/Fractor.md) - TYPO3 Fractor configuration and usage
- [PHP CS Fixer](docs/user-guide/tool/PhpCsFixer.md) - PHP coding standards fixer configuration
- [PHPStan](docs/user-guide/tool/Phpstan.md) - Static analysis tool configuration
- [Rector](docs/user-guide/tool/Rector.md) - TYPO3 Rector configuration and usage
- [TypoScript Lint](docs/user-guide/tool/TypoScriptLint.md) - TypoScript linting configuration

[typo3-fractor]: https://packagist.org/packages/a9f/typo3-fractor
[editorconfig-cli]: https://packagist.org/packages/armin/editorconfig-cli
[composer-normalize]: https://packagist.org/packages/ergebnis/composer-normalize
[typoscript-lint]: https://packagist.org/packages/helmich/typo3-typoscript-lint
[phpstan]: https://packagist.org/packages/phpstan/phpstan
[typo3-rector]: https://packagist.org/packages/ssch/typo3-rector
[coding-standards]: https://packagist.org/packages/typo3/coding-standards
