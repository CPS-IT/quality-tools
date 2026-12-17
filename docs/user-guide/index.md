# CPSIT Quality Tools - User Guide

This user guide covers CPSIT Quality Tools, a command-line interface for TYPO3 quality assurance tools.

## Overview

CPSIT Quality Tools provides the `qt` command for running quality assurance tools on TYPO3 projects. It finds the project root, uses preconfigured tool configurations and offers short commands for each tool.

## What's Included

* Project root detection, see [Project Detection](project-detection.md)
* YAML configuration:
  * Configuration in `.quality-tools.yaml`
  * Hierarchical merge (package defaults, global user config, project config, command line options)
  * Custom tool configuration files via the `config_file` option
  * Auto-discovery of tool configuration files in the project root and in `config/`
  * Environment variable interpolation with defaults
  * JSON Schema validation
* Memory limit estimate for Rector, Fractor, PHPStan and PHP CS Fixer, based on the files in the scanned paths; see [Memory Calculation](optimization.md#memory-calculation)
* Tool commands:
  * `qt lint:rector` - Rector dry-run analysis
  * `qt fix:rector` - Apply Rector fixes
  * `qt lint:phpstan` - PHPStan static analysis
  * `qt lint:php-cs-fixer` - PHP CS Fixer analysis
  * `qt fix:php-cs-fixer` - Apply PHP CS Fixer fixes
  * `qt lint:fractor` - Fractor TypoScript analysis
  * `qt fix:fractor` - Apply Fractor fixes
  * `qt lint:typoscript` - TypoScript Lint validation
  * `qt lint:composer` - Composer.json validation
  * `qt fix:composer` - Composer.json normalization
* Configuration commands:
  * `qt config:init` - Initialize configuration with project templates
  * `qt config:validate` - Validate YAML configuration
  * `qt config:show` - Display resolved configuration
* Scan path configuration with glob entries and vendor package entries
* Custom tool configuration (`--config` option) and target path (`--path` option)
* Tool output is forwarded and the exit code of the tool is returned

## Table of Contents

1. [Installation Guide](installation.md) - How to install and set up the tool
2. [Getting Started](getting-started.md) - Basic usage and first steps
3. [Dynamic Resource Optimization](optimization.md) - How the memory limit is calculated
4. [Project Detection](project-detection.md) - How the tool finds the project root
5. [Configuration](configuration.md) - Configuration system with hierarchical override support
6. [Versioning and TYPO3 Compatibility](versioning.md) - How quality-tools versions map to TYPO3 versions
7. [Troubleshooting](troubleshooting.md) - Common issues and solutions

## Configuration System

- **Single configuration file**: manage all tools from `.quality-tools.yaml`
- **Custom tool configs**: custom tool configuration files via the `config_file` option
- **Auto-discovery**: tool configuration files in the project root and in `config/`
- **Configuration hierarchy**: package defaults, global config, project config, command line options
- **Environment variables**: `${VAR:-default}` syntax for [allowed variables](configuration/environment-variables.md#allowed-variables)

### Documentation
- [Configuration Reference](configuration/reference.md) - Reference for the configuration options and hierarchy
- [YAML Configuration Guide](configuration/yaml-configuration.md) - Guide to the YAML configuration
- [Project Templates](configuration/templates.md) - Templates for different TYPO3 project types
- [Environment Variables](configuration/environment-variables.md) - Using environment variables in configurations
- [Migration Guide](configuration/migration.md) - Migrating from tool-specific configurations
- [Configuration Troubleshooting](configuration/troubleshooting.md) - Diagnosing configuration issues

## Quick Start

See the [Getting Started](getting-started.md) guide to begin using the tool.

## Example Output

The Rector, Fractor, PHPStan and PHP CS Fixer commands print the scanned paths, the file counts and the memory limit before the tool starts:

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

## Requirements

* PHP 8.3 or higher
* TYPO3 v14 for quality-tools 14.x; for TYPO3 v13 use quality-tools 13.x, see [Versioning and TYPO3 Compatibility](versioning.md)
* Composer for dependency management

## Support

If you encounter issues not covered in the troubleshooting guide, please refer to the project documentation or file an issue on the project repository.
