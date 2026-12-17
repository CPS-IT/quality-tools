# Project Templates Guide

This guide describes the templates that `qt config:init` uses to create a `.quality-tools.yaml` file.

## Overview

A template is a starting point for the configuration of a project. `qt config:init` writes the selected template to `.quality-tools.yaml` in the project root. The file can then be adjusted like any other configuration file.

## Available Templates

| Template             | Intended for           | Scan paths                                 | PHPStan level | PHPStan memory |
|----------------------|------------------------|--------------------------------------------|---------------|----------------|
| `default`            | General TYPO3 projects | packages/, config/system/                  | 6             | 1G             |
| `typo3-extension`    | Extension development  | Classes/, Configuration/, Tests/           | 8             | 512M           |
| `typo3-site-package` | Site package projects  | packages/, config/                         | 6             | 1G             |
| `typo3-distribution` | TYPO3 distributions    | packages/, config/system/, config/sites/   | 5             | 2G             |

All templates set `php_version: "8.3"`, `typo3_version: "14.0"` and the Rector level `typo3-14`.

## Keys Without Effect

The generated files contain some keys that no tool runner currently reads. Changing them does not change how the tools run:

- `tools.<tool>.enabled` - a tool with `enabled: false` still runs when its command is called
- `output.*` (`verbosity`, `colors`, `progress`)
- `performance.*` (`parallel`, `max_processes`, `cache_enabled`); parallel processing and memory are derived from the project size, see [Memory Calculation](../optimization.md#memory-calculation)
- `project.typo3_version` and `project.name` - informational only; the TYPO3 target is selected with `tools.rector.level` and `tools.fractor.level`
- `tools.fractor.indentation` and `tools.typoscript-lint.indentation`
- `tools.php-cs-fixer.preset` and `tools.php-cs-fixer.cache`
- `tools.rector.dry_run`

The keys that take effect are `project.php_version` (Rector), `paths.scan`, `paths.exclude`, `tools.rector.level`, `tools.fractor.level`, `tools.phpstan.level`, `tools.phpstan.memory_limit`, `tools.<tool>.config_file` and `tools.<tool>.paths`. See the [Configuration Reference](reference.md) for details.

Two consequences of the generated values:

- `paths.exclude` is added to the default exclude list (for example `Tests/`, `public/`, `typo3/`). The default entries still apply and cannot be removed.
- `tools.phpstan.level` and `tools.phpstan.memory_limit` override the level of a project `phpstan.neon`. Command line options (`--level`, `--memory-limit`) take precedence over both.

## Template Details

In the listings below, `<name>` is the project name (see [Project Name Detection](#project-name-detection)).

### Default Template

**Use Case:** General TYPO3 projects, starting point for custom configurations

**Command:**
```bash
vendor/bin/qt config:init --template=default
```

**Generated file:**
```yaml
# Quality Tools Configuration for <name>
# This file configures all quality analysis tools for your TYPO3 project
quality-tools:
  project:
    name: "<name>"
    php_version: "8.3"
    typo3_version: "14.0"

  paths:
    scan:
      - "packages/"
      - "config/system/"
    exclude:
      - "var/"
      - "vendor/"
      - "node_modules/"

  tools:
    rector:
      enabled: true
      level: "typo3-14"

    fractor:
      enabled: true
      indentation: 2

    phpstan:
      enabled: true
      level: 6
      memory_limit: "1G"

    php-cs-fixer:
      enabled: true
      preset: "typo3"

    typoscript-lint:
      enabled: true
      indentation: 2

  output:
    verbosity: "normal"
    colors: true
    progress: true

  performance:
    parallel: true
    max_processes: 4
    cache_enabled: true
```

`config:init` without `--template` uses this template.

### TYPO3 Extension Template

**Use Case:** Developing a single TYPO3 extension in its own repository

**Command:**
```bash
vendor/bin/qt config:init --template=typo3-extension
```

**Differences to the default template:**
- Scan paths `Classes/`, `Configuration/`, `Tests/`
- Excludes `var/`, `vendor/`, `.build/`
- PHPStan level 8, memory limit 512M

**Generated file:**
```yaml
# Quality Tools Configuration for <name> Extension
quality-tools:
  project:
    name: "<name>"
    php_version: "8.3"
    typo3_version: "14.0"

  paths:
    scan:
      - "Classes/"
      - "Configuration/"
      - "Tests/"
    exclude:
      - "var/"
      - "vendor/"
      - ".build/"

  tools:
    rector:
      enabled: true
      level: "typo3-14"

    fractor:
      enabled: true
      indentation: 2

    phpstan:
      enabled: true
      level: 8
      memory_limit: "512M"

    php-cs-fixer:
      enabled: true
      preset: "typo3"

    typoscript-lint:
      enabled: true
      indentation: 2

  output:
    verbosity: "normal"
    colors: true

  performance:
    parallel: false
    cache_enabled: true
```

### TYPO3 Site Package Template

**Use Case:** Projects with site packages in `packages/`

**Command:**
```bash
vendor/bin/qt config:init --template=typo3-site-package
```

**Differences to the default template:**
- Scan paths `packages/`, `config/` (all of `config/`, including `config/sites/`)
- Excludes `var/`, `vendor/`, `public/`, `node_modules/`

**Generated file:**
```yaml
# Quality Tools Configuration for <name> Site Package
quality-tools:
  project:
    name: "<name>"
    php_version: "8.3"
    typo3_version: "14.0"

  paths:
    scan:
      - "packages/"
      - "config/"
    exclude:
      - "var/"
      - "vendor/"
      - "public/"
      - "node_modules/"

  tools:
    rector:
      enabled: true
      level: "typo3-14"

    fractor:
      enabled: true
      indentation: 2

    phpstan:
      enabled: true
      level: 6
      memory_limit: "1G"

    php-cs-fixer:
      enabled: true
      preset: "typo3"

    typoscript-lint:
      enabled: true
      indentation: 2

  output:
    verbosity: "normal"
    colors: true
    progress: true

  performance:
    parallel: true
    max_processes: 4
    cache_enabled: true
```

### TYPO3 Distribution Template

**Use Case:** Larger TYPO3 installations with several sites

**Command:**
```bash
vendor/bin/qt config:init --template=typo3-distribution
```

**Differences to the default template:**
- Scan paths additionally include `config/sites/`
- Excludes `var/`, `vendor/`, `public/`, `node_modules/`, `.build/`
- PHPStan level 5, memory limit 2G

**Generated file:**
```yaml
# Quality Tools Configuration for <name> Distribution
quality-tools:
  project:
    name: "<name>"
    php_version: "8.3"
    typo3_version: "14.0"

  paths:
    scan:
      - "packages/"
      - "config/system/"
      - "config/sites/"
    exclude:
      - "var/"
      - "vendor/"
      - "public/"
      - "node_modules/"
      - ".build/"

  tools:
    rector:
      enabled: true
      level: "typo3-14"

    fractor:
      enabled: true
      indentation: 2

    phpstan:
      enabled: true
      level: 5
      memory_limit: "2G"

    php-cs-fixer:
      enabled: true
      preset: "typo3"

    typoscript-lint:
      enabled: true
      indentation: 2

  output:
    verbosity: "normal"
    colors: true
    progress: true

  performance:
    parallel: true
    max_processes: 8
    cache_enabled: true
```

## Template Initialization

### Basic Initialization

```bash
# Initialize with the default template
vendor/bin/qt config:init

# Initialize with a specific template
vendor/bin/qt config:init --template=typo3-extension

# Overwrite an existing configuration file
vendor/bin/qt config:init --template=typo3-site-package --force
```

Without `--force`, `config:init` does not overwrite an existing `.quality-tools.yaml` and prints a hint to use `--force`. An unknown template name is rejected with the list of available templates.

### Project Name Detection

The project name in the generated file is taken from:

1. **composer.json** - the `name` field
2. **Directory name** - the name of the project root directory, if composer.json is missing, has no `name` or is not valid JSON

The project root is detected as described in [Project Detection](../project-detection.md).

**Example composer.json:**
```json
{
  "name": "vendor/my-extension",
  "type": "typo3-cms-extension"
}
```

**Generated file (excerpt):**
```yaml
# Quality Tools Configuration for vendor/my-extension Extension
quality-tools:
  project:
    name: "vendor/my-extension"
```

## Customizing Templates

### Post-Initialization Customization

After initializing with a template, edit `.quality-tools.yaml` for the project:

```bash
vendor/bin/qt config:init --template=typo3-extension
nano .quality-tools.yaml
```

**Common customizations:**

1. **Adjust the PHPStan level** for the state of the code base
2. **Add or remove scan paths** to match the project structure
3. **Select the TYPO3 target** with `tools.rector.level` and `tools.fractor.level` (`typo3-13` or `typo3-14`)
4. **Use environment variables** for values that differ between environments

### Example Customizations

#### Legacy Project
```yaml
quality-tools:
  tools:
    phpstan:
      level: 3  # Lower level for legacy code

    rector:
      level: "typo3-13"  # Target TYPO3 13
```

#### Stricter Extension
```yaml
quality-tools:
  tools:
    phpstan:
      level: 9  # Highest level accepted by the configuration schema
      memory_limit: "1G"
```

#### Multi-Site Distribution
```yaml
quality-tools:
  paths:
    scan:
      - "packages/"
      - "config/system/"
      - "config/sites/"
      - "custom/extensions/"
```

## Template Comparison

| Template | PHPStan Level | PHPStan Memory | Scan Paths | Exclude Paths |
|----------|---------------|----------------|------------|---------------|
| Default | 6 | 1G | packages/, config/system/ | var/, vendor/, node_modules/ |
| Extension | 8 | 512M | Classes/, Configuration/, Tests/ | var/, vendor/, .build/ |
| Site Package | 6 | 1G | packages/, config/ | var/, vendor/, public/, node_modules/ |
| Distribution | 5 | 2G | packages/, config/system/, config/sites/ | var/, vendor/, public/, node_modules/, .build/ |

## Advanced Template Usage

### Environment Variables

`config:init` writes fixed values; the generated file contains no placeholders. To use environment variables, edit `.quality-tools.yaml` and add placeholders. They are resolved each time the configuration is loaded:

```yaml
quality-tools:
  project:
    name: "${PROJECT_NAME:-template-project}"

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

Only allowlisted variable names are read, see [Allowed Variables](environment-variables.md#allowed-variables). A placeholder with a name that is not on the list silently resolves to its default value.

### Custom Path Templates

For non-standard project structures, initialize a template and replace the paths:

```yaml
quality-tools:
  paths:
    scan:
      - "src/"           # Custom source directory
      - "lib/"           # Custom library directory
      - "config/"
    exclude:
      - "var/"
      - "vendor/"
      - "legacy/"        # Exclude legacy code
      - "third-party/"   # Exclude third-party code
```

## Recommended Workflow

1. Choose a template based on the project type
2. Initialize the configuration with the template
3. Validate the configuration
4. Run the tools to check the result
5. Adjust the configuration as needed

```bash
vendor/bin/qt config:init --template=typo3-site-package
vendor/bin/qt config:validate
vendor/bin/qt lint:phpstan
# Edit .quality-tools.yaml as needed
vendor/bin/qt config:validate
```

### Team Consistency

Commit `.quality-tools.yaml` to version control, and note the template and the changes in the project README:

````markdown
## Quality Tools

This project uses the TYPO3 site package template:

```bash
vendor/bin/qt config:init --template=typo3-site-package
```

Customizations made:
- PHPStan level raised to 7
- Added a scan path for legacy integration
````

## Troubleshooting Templates

1. **Wrong template for the project type**
   ```bash
   vendor/bin/qt config:init --template=typo3-extension --force
   ```

2. **Template does not match the project structure**
   Edit `paths.scan` and `paths.exclude` in `.quality-tools.yaml`.

3. **Validate and inspect the configuration**
   ```bash
   vendor/bin/qt config:validate
   vendor/bin/qt config:show
   vendor/bin/qt lint:phpstan
   vendor/bin/qt lint:rector
   vendor/bin/qt lint:php-cs-fixer
   ```
