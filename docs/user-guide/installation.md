# Installation Guide

This guide covers the installation and setup of CPSIT Quality Tools for your TYPO3 project.

## Requirements

Before installing CPSIT Quality Tools, ensure your system meets these requirements:

* **PHP**: 8.3 or higher
* **TYPO3**: v14 for quality-tools 14.x; for TYPO3 v13 use quality-tools 13.x
* **Composer**

## Installation

Install CPSIT Quality Tools as a development dependency in your TYPO3 project:

```bash
composer require --dev cpsit/quality-tools
```

This installs `qt` and the tools it runs as development dependencies of the project. Pin to the major version matching your TYPO3 version (e.g. `cpsit/quality-tools:^13.0` for TYPO3 v13) - see [Versioning and TYPO3 Compatibility](versioning.md).

## Verification

After installation, verify the tool is working correctly:

```bash
vendor/bin/qt --version
vendor/bin/qt list
```

`qt --version` prints the application name and version, and `qt list` shows the available commands. If Composer uses a custom `vendor-dir`, the binary is in that directory's `bin/` folder (e.g. `app/vendor/bin/qt`).

qt runs the tools from the `bin/` directory of the project's own vendor directory. A global Composer installation of qt therefore only works if the project has the tools installed itself; install qt in the project as shown above.

## Post-Installation Setup

### 1. TYPO3 Project Structure

qt takes the nearest directory with a `composer.json` as the project root; it does not check for TYPO3 dependencies. See [Project Detection](project-detection.md).

### 2. Directory Structure

Your TYPO3 project should follow a standard structure:

```
your-project/
|-- composer.json          # Project composer.json
|-- vendor/                # Composer dependencies
|   `-- bin/
|       `-- qt             # Quality Tools binary
|-- config/                # TYPO3 configuration (config/system/ is scanned by default)
|-- packages/              # Custom packages/extensions (scanned by default)
`-- ...
```

## Dependencies

Installing CPSIT Quality Tools also installs these tools. The package ships configurations for Rector, Fractor, PHPStan, PHP CS Fixer and TypoScript Lint in its `config/` directory.

* **Rector** - PHP code modernization and automated refactoring
* **Fractor** - TYPO3 TypoScript modernization
* **PHPStan** - Static analysis for PHP code quality
* **PHP CS Fixer** - Code style fixing based on TYPO3 standards
* **TypoScript Lint** - Linting for TYPO3 TypoScript files
* **EditorConfig CLI** - EditorConfig validation
* **Composer Normalize** - Composer.json normalization

## Next Steps

Once installation is complete:

1. Read the [Getting Started](getting-started.md) guide for basic usage
2. Check [Versioning and TYPO3 Compatibility](versioning.md) to confirm you installed the version matching your TYPO3 project
3. Learn about [Project Detection](project-detection.md) to understand how the tool finds the project root
4. Configure the tools, see [Configuration](configuration.md) and [Environment Variables](configuration/environment-variables.md)
5. Review [Troubleshooting](troubleshooting.md) for common installation issues

## Uninstallation

To remove CPSIT Quality Tools:

```bash
composer remove --dev cpsit/quality-tools
```
