# Getting Started

This guide will help you start using CPSIT Quality Tools with your TYPO3 project.

## Prerequisites

Before you begin, ensure you have:

* [Installed CPSIT Quality Tools](installation.md) in your TYPO3 project
* A TYPO3 project with a `composer.json` in its root directory
* PHP CLI access to run commands

## Basic Usage

### Running the Tool

Navigate to your TYPO3 project root and run the quality tools command:

```bash
vendor/bin/qt
```

### Available Commands

CPSIT Quality Tools provides these commands:

#### Help and Information Commands
```bash
# View all available commands and options
vendor/bin/qt help
vendor/bin/qt --help

# Check the installed version
vendor/bin/qt --version

# List all available commands
vendor/bin/qt list
```

#### Lint Commands (Analysis Only)
These commands analyze your code without making changes:

```bash
# Rector - Analyze code for modernization opportunities
vendor/bin/qt lint:rector

# PHPStan - Static analysis with configurable options
vendor/bin/qt lint:phpstan
vendor/bin/qt lint:phpstan --level=8 --memory-limit=1G

# PHP CS Fixer - Check coding standards compliance
vendor/bin/qt lint:php-cs-fixer

# Fractor - Analyze TypoScript for modernization
vendor/bin/qt lint:fractor

# TypoScript Lint - Validate TypoScript syntax
vendor/bin/qt lint:typoscript

# Composer - Validate composer.json structure
vendor/bin/qt lint:composer
```

#### Fix Commands (Apply Changes)
These commands make actual changes to your codebase:

```bash
# Rector - Apply automated code modernization
vendor/bin/qt fix:rector

# PHP CS Fixer - Fix coding standards violations
vendor/bin/qt fix:php-cs-fixer

# Fractor - Apply TypoScript modernization
vendor/bin/qt fix:fractor

# Composer - Normalize composer.json formatting
vendor/bin/qt fix:composer
```

#### Command Options
The tool commands support these options:

```bash
# Custom configuration file (all tool commands except lint:composer and fix:composer)
vendor/bin/qt lint:rector --config=/path/to/custom/rector.php

# Custom target path (all tool commands)
vendor/bin/qt lint:phpstan --path=packages/my-extension

# Verbose output for debugging (all commands)
vendor/bin/qt lint:rector --verbose

# Get help for specific command
vendor/bin/qt lint:phpstan --help
```

Run commands with a relative `--path` from the project root: the path is checked against the current directory, but the tool runs in the project root.

## Project Detection

qt takes the nearest directory with a `composer.json`, starting from the current directory, as the project root. It does not check for TYPO3 dependencies. The `QT_PROJECT_ROOT` environment variable overrides the detection. See [Project Detection](project-detection.md) for details.

### Supported Project Structure

**Standard Composer-based TYPO3:**
```
your-project/
|-- composer.json       # Project composer.json
|-- vendor/
|-- config/
|   `-- system/         # Scanned by default
`-- packages/           # Scanned by default
    |-- your-sitepackage/
    `-- custom-extension/
```

## Working Directory

Run CPSIT Quality Tools from the project root:

```bash
vendor/bin/qt lint:phpstan
```

From a subdirectory, the nearest `composer.json` wins. If an extension in `packages/` has its own `composer.json`, running qt inside it takes the extension directory as the project root, and the tool commands fail because the extension has no vendor directory. Set `QT_PROJECT_ROOT` in that case:

```bash
QT_PROJECT_ROOT=/path/to/project ../../vendor/bin/qt lint:phpstan
```

## Command Structure

CPSIT Quality Tools follows standard Symfony Console application patterns:

```bash
vendor/bin/qt [options] [command] [arguments]
```

### Global Options

These options are available for all commands:

| Option | Description |
|--------|-------------|
| `-h, --help` | Display help information |
| `-V, --version` | Display version information |
| `-v, --verbose` | Increase verbosity of output |
| `-q, --quiet` | Suppress output |

### Examples

```bash
# Get help for the application
vendor/bin/qt --help

# Check version with verbose output
vendor/bin/qt --version --verbose

# Run with quiet mode (minimal output)
vendor/bin/qt --quiet [command]
```

## Next Steps

Now that you understand the basics:

1. **Learn about project detection**: Read [Project Detection](project-detection.md) to understand how the tool finds the project root
2. **Configure the tool**: Check [Configuration](configuration.md) for configuration options and the [Configuration Reference](configuration/reference.md) for scan and exclude paths
3. **Troubleshoot issues**: See [Troubleshooting](troubleshooting.md) for solutions to common problems

## Tips for Effective Usage

### Best Practices

1. **Run from project root**: see [Working Directory](#working-directory)
2. **Use version control**: Always commit your changes before running quality tools that modify code
3. **Test incrementally**: Start with lint commands to analyze before applying fixes
4. **Use lint before fix**: Always run lint commands first to see what changes will be made

### Integration with Development Workflow

Consider integrating CPSIT Quality Tools into your development process:

```bash
# Example development workflow
git checkout -b feature/new-functionality
# ... make your changes ...

# Analyze code quality
vendor/bin/qt lint:rector
vendor/bin/qt lint:phpstan
vendor/bin/qt lint:php-cs-fixer

# Apply fixes if needed
vendor/bin/qt fix:php-cs-fixer
vendor/bin/qt fix:rector

# Final validation
vendor/bin/qt lint:phpstan
git add .
git commit -m "Your changes with quality improvements"
```
