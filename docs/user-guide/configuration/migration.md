# Migration Guide

This guide helps you move from tool-specific configuration files to a `.quality-tools.yaml` file.

## Overview

`.quality-tools.yaml` covers the settings that qt passes to the tools: scan paths, excludes, the TYPO3 and PHP target for Rector and Fractor, and the PHPStan level and memory limit. Everything else (rules, rule sets, PHPStan includes, ignored errors, file patterns) comes from a tool configuration file: either the one shipped with the package in `config/`, or a project file.

**What the YAML file provides:**
- One file for paths and the main tool settings
- Environment variables from an allowlist, see [Allowed Variables](environment-variables.md#allowed-variables)
- JSON Schema validation with `qt config:validate`
- Configuration hierarchy and merging

## What Still Comes From qt When a Project Tool Config Exists

qt detects project tool configuration files such as `rector.php`, `fractor.php`, `phpstan.neon`, `phpstan.neon.dist`, `.php-cs-fixer.php`, `.php-cs-fixer.dist.php` and `typoscript-lint.yml` in the project root or in `config/`, and passes them to the tool instead of the shipped configuration. A file can also be set with `--config` or `tools.<tool>.config_file`.

Even then, qt still sets:

- **Scan paths**: qt passes `paths.scan` (default `packages/`, `config/system/`) or `tools.<tool>.paths.scan` to the tool. These replace the paths in the project file, for example `parameters.paths` in `phpstan.neon` or `withPaths()` in `rector.php`.
- **Excludes**: qt passes `paths.exclude` and `tools.<tool>.paths.exclude`. For PHPStan, qt writes them together with the scan paths into a temporary configuration that includes the project file.
- **PHPStan level and memory limit**: `tools.phpstan.level` and `tools.phpstan.memory_limit` override the level in `phpstan.neon`. Command line options (`--level`, `--memory-limit`) take precedence. Without any of these, the level of the neon file applies and the memory limit is calculated, see [Memory Calculation](../optimization.md#memory-calculation).

When a project `rector.php` or `fractor.php` is used, `tools.rector.level` and `tools.fractor.level` have no effect, because they only select between the shipped configuration files.

See the [Configuration Reference](reference.md) for all paths and keys.

## Migration Strategy

### Gradual Migration

1. **Initialize the YAML configuration** with a template
2. **Move one tool at a time** and compare the results
3. **Remove project tool configs** that only contained paths and settings now covered by the YAML file
4. **Keep project tool configs** for rules, includes and other settings the YAML file does not cover

## Tool-Specific Migration

### Rector Migration

**Before (rector.php, based on the shipped config/rector-typo3-13.php):**
```php
<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\ValueObject\PhpVersion;
use Ssch\TYPO3Rector\CodeQuality\General\ExtEmConfRector;
use Ssch\TYPO3Rector\Configuration\Typo3Option;
use Ssch\TYPO3Rector\Set\Typo3LevelSetList;
use Ssch\TYPO3Rector\Set\Typo3SetList;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/packages',
        __DIR__ . '/config/system',
    ])
    ->withSkip([
        __DIR__ . '/packages/*/Resources/Private/Libs/*',
    ])
    ->withPhpVersion(PhpVersion::PHP_83)
    ->withSets([
        Typo3SetList::CODE_QUALITY,
        Typo3SetList::GENERAL,
        Typo3LevelSetList::UP_TO_TYPO3_13,
    ])
    ->withPHPStanConfigs([Typo3Option::PHPSTAN_FOR_RECTOR_PATH])
    ->withConfiguredRule(ExtEmConfRector::class, [
        ExtEmConfRector::TYPO3_VERSION_CONSTRAINT => '13.4.0-13.4.99',
    ]);
```

**After (YAML):**
```yaml
quality-tools:
  project:
    php_version: "8.3"

  paths:
    scan:
      - "packages/"
      - "config/system/"
    exclude:
      - "packages/*/Resources/Private/Libs/*"

  tools:
    rector:
      level: "typo3-13"
```

`tools.rector.level` selects the shipped `config/rector-typo3-13.php` or `config/rector-typo3-14.php` (default `typo3-14`). `project.php_version` (or `tools.rector.php_version`) sets the PHP version for Rector. `project.typo3_version` is informational and does not select the TYPO3 target.

### PHPStan Migration

**Before (phpstan.neon):**
```neon
includes:
    - vendor/saschaegerer/phpstan-typo3/extension.neon

parameters:
    level: 6
    paths:
        - packages
        - config/system
    excludePaths:
        - packages/*/Resources/Private/Libs/*
        - packages/*/Tests/Acceptance/*
        - var/*
        - vendor/*

    ignoreErrors:
        - '#Call to an undefined method.*#'
```

**After (YAML):**
```yaml
quality-tools:
  paths:
    scan:
      - "packages/"
      - "config/system/"
    exclude:
      - "packages/*/Resources/Private/Libs/*"
      - "packages/*/Tests/Acceptance/*"
      - "var/"
      - "vendor/"

  tools:
    phpstan:
      level: 6
      memory_limit: "1G"
```

The YAML file has no equivalent for `includes` and `ignoreErrors`, and the shipped `config/phpstan.neon` contains only `level` and `paths`. Keep these entries in a project `phpstan.neon`:

```neon
includes:
    - vendor/saschaegerer/phpstan-typo3/extension.neon

parameters:
    ignoreErrors:
        - '#Call to an undefined method.*#'
```

qt uses this file and adds the scan paths, excludes, level and memory limit from the YAML file.

A configured `paths.exclude` list is added to the default exclude list.

### PHP CS Fixer Migration

**Before (.php-cs-fixer.php):**
```php
<?php

$config = new PhpCsFixer\Config();
return $config
    ->setFinder(
        PhpCsFixer\Finder::create()
            ->in(__DIR__ . '/packages')
            ->in(__DIR__ . '/config/system')
            ->exclude([
                'Resources/Private/Libs',
                'Documentation',
            ])
    )
    ->setRules([
        '@TYPO3' => true,
        'declare_strict_types' => true,
    ])
    ->setRiskyAllowed(true)
    ->setUsingCache(true);
```

**After (YAML):**
```yaml
quality-tools:
  paths:
    scan:
      - "packages/"
      - "config/system/"
    exclude:
      - "*/Resources/Private/Libs/*"
      - "*/Documentation/*"
```

The shipped `config/php-cs-fixer.php` uses the TYPO3 coding standards (`typo3/coding-standards`). `tools.php-cs-fixer.preset` and `tools.php-cs-fixer.cache` currently have no effect. Rules that differ from the TYPO3 coding standards need a project `.php-cs-fixer.php`.

### Fractor Migration

**Before (fractor.php, based on the shipped config/fractor-typo3-14.php):**
```php
<?php

declare(strict_types=1);

use a9f\Fractor\Configuration\FractorConfiguration;
use a9f\FractorTypoScript\Configuration\TypoScriptProcessorOption;
use a9f\Typo3Fractor\Set\Typo3LevelSetList;
use Helmich\TypoScriptParser\Parser\Printer\PrettyPrinterConfiguration;

return FractorConfiguration::configure()
    ->withPaths([
        __DIR__ . '/packages/',
        __DIR__ . '/config/sites/',
    ])
    ->withSets([
        Typo3LevelSetList::UP_TO_TYPO3_14,
    ])
    ->withOptions([
        TypoScriptProcessorOption::INDENT_SIZE => 2,
        TypoScriptProcessorOption::INDENT_CHARACTER => PrettyPrinterConfiguration::INDENTATION_STYLE_SPACES,
    ]);
```

**After (YAML):**
```yaml
quality-tools:
  tools:
    fractor:
      level: "typo3-14"
      paths:
        scan:
          - "packages/"
          - "config/sites/"
```

Use `tools.fractor.paths.scan` rather than `paths.scan`: `paths.scan` applies to all tools, so `config/sites/` would also be scanned by Rector, PHPStan and PHP CS Fixer. Without tool-specific paths, qt runs Fractor on the global scan paths (default `packages/`, `config/system/`), not on `config/sites/`.

The shipped Fractor configuration uses an indentation of 2 spaces. `tools.fractor.indentation` currently has no effect.

### TypoScript Lint Migration

**Before (typoscript-lint.yml):**
```yaml
paths:
  - packages/*/Configuration/TypoScript/
  - packages/*/Resources/Private/TypoScript/
  - config/sites/*/

sniffs:
  - class: Indentation
    parameters:
      indentPerLevel: 2
  - class: DeadCode
  - class: OperatorWhitespace
  - class: DuplicateAssignment

filePatterns:
  - "*.typoscript"
  - "*.ts"
  - "*.txt"
```

**After (YAML):**
```yaml
quality-tools:
  tools:
    typoscript-lint:
      paths:
        scan:
          - "packages/"
          - "config/sites/"
```

qt passes the scan paths to TypoScript Lint, which searches them for files matching the `filePatterns` of the configuration. The shipped `config/typoscript-lint.yml` only matches `*.typoscript` and `*.tsconfig`. Files ending in `.ts` or `.txt` are not linted with it. Keep a project `typoscript-lint.yml` if you need other file patterns or sniff settings. `tools.typoscript-lint.indentation` currently has no effect; the shipped configuration uses 2 spaces.

## Complete Migration Examples

### Example 1: TYPO3 Extension

```yaml
# .quality-tools.yaml
quality-tools:
  project:
    name: "my-extension"
    php_version: "8.3"

  paths:
    scan:
      - "Classes/"
      - "Configuration/"
      - "Tests/"
    exclude:
      - "vendor/"
      - ".build/"

  tools:
    rector:
      level: "typo3-14"

    phpstan:
      level: 8
      memory_limit: "512M"
```

### Example 2: Site Package

```yaml
# .quality-tools.yaml
quality-tools:
  project:
    name: "client-site-package"
    php_version: "8.3"

  paths:
    scan:
      - "packages/"
      - "config/system/"
    exclude:
      - "var/"
      - "public/"
      - "node_modules/"

  tools:
    rector:
      level: "typo3-14"

    fractor:
      level: "typo3-14"
      paths:
        scan:
          - "packages/"
          - "config/sites/"

    phpstan:
      level: 6
      memory_limit: "1G"
```

## Step-by-Step Migration Process

### Step 1: Backup Current Configuration

```bash
mkdir config-backup
cp rector.php phpstan.neon .php-cs-fixer.php typoscript-lint.yml config-backup/
```

### Step 2: Initialize YAML Configuration

```bash
# Choose a template, see templates.md
vendor/bin/qt config:init --template=typo3-site-package
```

See the [Project Templates Guide](templates.md) for the generated content and the keys that currently have no effect.

### Step 3: Test Each Tool

```bash
vendor/bin/qt lint:rector
vendor/bin/qt lint:phpstan
vendor/bin/qt lint:php-cs-fixer
vendor/bin/qt lint:fractor
vendor/bin/qt lint:typoscript
```

The `lint:*` commands always run in analysis mode; they have no `--dry-run` option.

### Step 4: Compare Results

```bash
# Old way
app/vendor/bin/rector process -c rector.php --dry-run

# New way
vendor/bin/qt lint:rector
```

Each `qt` run prints the paths it analyses. Differences usually come from the scan paths and excludes, which qt sets even when a project tool config is used.

### Step 5: Keep Custom Rules

For custom rules or complex configurations, keep the tool-specific file. qt finds it in the project root or in `config/`; other locations can be set with `--config` or `tools.<tool>.config_file`:

```bash
vendor/bin/qt lint:rector --config=custom-rector.php
```

```yaml
quality-tools:
  tools:
    rector:
      config_file: "build/rector.php"
```

### Step 6: Remove Old Configuration Files

Remove project tool configs that no longer contain anything beyond what the YAML file sets:

```bash
rm rector.php
rm .php-cs-fixer.php
# Keep phpstan.neon if it contains includes or ignoreErrors
# Keep typoscript-lint.yml if it uses other file patterns or sniffs
```

## Multi-Environment Configuration

Placeholders in `.quality-tools.yaml` are resolved from environment variables each time the configuration is loaded:

```yaml
quality-tools:
  project:
    name: "${PROJECT_NAME:-my-project}"

  tools:
    phpstan:
      level: "${PHPSTAN_LEVEL:-6}"
      memory_limit: "${PHPSTAN_MEMORY:-1G}"
```

```bash
# Development
PHPSTAN_LEVEL=5 PHPSTAN_MEMORY=512M vendor/bin/qt lint:phpstan

# CI
PHPSTAN_LEVEL=8 PHPSTAN_MEMORY=2G vendor/bin/qt lint:phpstan
```

Only allowlisted names are read, see [Allowed Variables](environment-variables.md#allowed-variables). A placeholder with a name that is not on the list silently resolves to its default value.

## Troubleshooting Migration

### Common Issues

1. **Tools analyse different files than before**
   - qt replaces the paths of project tool configs with `paths.scan`
   - A configured `paths.exclude` is added to the default exclude list
   - Use `tools.<tool>.paths` for tool-specific paths

2. **Different PHPStan results**
   - Check `tools.phpstan.level` in the YAML file; it overrides the level in `phpstan.neon`
   - Keep `includes` and `ignoreErrors` in a project `phpstan.neon`

3. **Missing custom rules**
   - Keep tool-specific configs for custom rules
   - Use `--config` or `tools.<tool>.config_file`

### Debugging Steps

1. **Validate the configuration**
   ```bash
   vendor/bin/qt config:validate
   ```

2. **Show the resolved configuration**
   ```bash
   vendor/bin/qt config:show
   ```

3. **Run with increased verbosity**
   ```bash
   vendor/bin/qt lint:phpstan --verbose
   ```

4. **Compare with a direct tool run**
   ```bash
   app/vendor/bin/phpstan analyse -c phpstan.neon packages/
   vendor/bin/qt lint:phpstan
   ```

## Migration Checklist

- [ ] Backup existing configuration files
- [ ] Initialize the YAML configuration with a template
- [ ] Test each tool individually
- [ ] Compare results with the previous configuration
- [ ] Keep project tool configs for rules, includes and ignored errors
- [ ] Update CI/CD pipelines
- [ ] Remove tool configs that are no longer needed

## Getting Help

1. See the [Configuration Reference](reference.md) for all available options
2. See the [YAML Configuration Guide](yaml-configuration.md) for examples
3. Use `vendor/bin/qt config:validate` and `vendor/bin/qt config:show` for debugging
