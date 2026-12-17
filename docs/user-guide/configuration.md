# Configuration

CPSIT Quality Tools can be customized with YAML configuration files, environment variables and command line options. This guide gives an overview. All configuration keys, their defaults and their effect are listed in the [Configuration Reference](configuration/reference.md).

## Environment Variables

### QT_PROJECT_ROOT

Sets the project root directory and skips the automatic detection.

**Usage:**
```bash
export QT_PROJECT_ROOT=/path/to/your/project
```

**Examples:**

```bash
# Unix/Linux/macOS - Temporary override
QT_PROJECT_ROOT=/var/www/mysite vendor/bin/qt lint:phpstan

# Unix/Linux/macOS - Persistent override
export QT_PROJECT_ROOT=/var/www/mysite
vendor/bin/qt lint:phpstan

# Windows - Temporary override
set QT_PROJECT_ROOT=C:\xampp\htdocs\mysite && vendor\bin\qt lint:phpstan

# Windows - Persistent override
setx QT_PROJECT_ROOT "C:\xampp\htdocs\mysite"
vendor\bin\qt lint:phpstan
```

**When to Use:**
- Automatic project detection finds the wrong directory, e.g. a package with its own `composer.json`
- Running from outside the project directory
- CI/CD pipelines and Docker containers

**Requirements:**
- The path must exist and be a directory. Otherwise it is ignored and the automatic detection is used.
- The path is used as the project root without further checks.

See [Project Detection](project-detection.md) for the automatic detection.

### QT_DEBUG

If `QT_DEBUG` is set to `true` and qt stops with an unexpected error, the stack trace of that error is printed in addition to the error message. It has no other effect.

```bash
QT_DEBUG=true vendor/bin/qt lint:phpstan
```

## Command-Line Options

### Global Options

These options are available for all commands:

| Option      | Short  | Description                                     | Default  |
|-------------|--------|-------------------------------------------------|----------|
| `--help`    | `-h`   | Display help information                        | -        |
| `--version` | `-V`   | Display version information                     | -        |
| `--verbose` | `-v`   | Increase verbosity (can be used multiple times) | Normal   |
| `--quiet`   | `-q`   | Only errors are displayed                       | -        |

The tool commands also accept `--path`, and all except `lint:composer` and `fix:composer` accept `--config`; `lint:phpstan` accepts `--level` and `--memory-limit`. Use `--help` on a command to see its options.

### Verbosity Levels

```bash
# Normal output
vendor/bin/qt lint:rector

# Verbose output (-v)
vendor/bin/qt lint:rector -v
```

With `-v` the commands show additional information, for example the analysed paths and, for `config:show`, the configuration files that were read. `-vv` and `-vvv` are accepted as in any Symfony Console application.

### Quiet Mode

Suppress all output except errors:

```bash
vendor/bin/qt lint:phpstan --quiet
```

## Configuration Files

### Files That Are Read

qt reads the following YAML files, if they exist. Every existing file is read and merged; they are not alternatives.

| Location                     | File names                                                                      |
|------------------------------|---------------------------------------------------------------------------------|
| Home directory               | `~/.quality-tools.yaml`                                                         |
| `config/` of the project     | `config/quality-tools.yaml`, `config/.quality-tools.yaml`, `config/quality-tools.yml` |
| Project root                 | `quality-tools.yaml`, `.quality-tools.yaml`, `quality-tools.yml`                |

`quality-tools.yaml` files in package directories (e.g. `packages/*/quality-tools.yaml`) are not read.

### Merge Order

The sources are merged in this order; a later source overrides an earlier one:

1. Package defaults
2. `~/.quality-tools.yaml`
3. `config/quality-tools.yaml`, then `config/.quality-tools.yaml`, then `config/quality-tools.yml`
4. `quality-tools.yaml`, then `.quality-tools.yaml`, then `quality-tools.yml` in the project root
5. Command line options (`--config`, `--path`, and `--level` / `--memory-limit` of `lint:phpstan`)

If several files exist in the same directory, the last one in the list wins. Using one file per directory avoids surprises.

Merge rules:

- **Single values** (strings, numbers, booleans): the later source replaces the value.
- **Sections** (`project`, `tools`, `tools.<tool>`, ...): merged key by key.
- **Lists** (`paths.scan`, `paths.exclude`, `tools.<tool>.paths.scan`, ...): combined across files, duplicates are removed.
- **`paths.scan`**: the first `paths.scan` of your files replaces the default scan paths (`packages/`, `config/system/`); lists from further files are added to it. `tools.<tool>.paths.scan` replaces the global scan paths for that tool.
- **`paths.exclude`**: combined with the default exclude paths. The defaults cannot be removed by configuration.
- **Relative paths** are resolved against the project root, regardless of which file sets them.

See [How Scan Paths Are Resolved](configuration/reference.md#how-scan-paths-are-resolved) and [How Exclude Paths Are Applied](configuration/reference.md#how-exclude-paths-are-applied) for details.

Each file is validated against the JSON schema. If a file is invalid and other configuration files exist, the invalid file is skipped; `qt config:show -v` lists it under "Some configuration files could not be loaded". If it is the only file, the command stops with an error.

### Tool Configuration Files

By default qt runs each tool with the configuration shipped in this package. A project can provide its own tool configuration instead.

#### Auto-Discovery

qt uses these files if they exist:

**Project Root:**
- `rector.php` (Rector)
- `phpstan.neon`, `phpstan.neon.dist` (PHPStan)
- `.php-cs-fixer.dist.php`, `.php-cs-fixer.php` (PHP CS Fixer)
- `typoscript-lint.yml`, `typoscript-lint.yaml` (TypoScript Lint)
- `fractor.php` (Fractor)

**Config Directory:**
- `config/rector.php`
- `config/phpstan.neon`
- `config/.php-cs-fixer.dist.php`
- `config/.php-cs-fixer.php`
- `config/typoscript-lint.yml`, `config/typoscript-lint.yaml`
- `config/fractor.php`

#### Custom Configuration Files

A different file can be set with `config_file`:

```yaml
quality-tools:
  tools:
    rector:
      config_file: "custom/my-rector-config.php"

    phpstan:
      config_file: "config/custom/phpstan.neon"

    php-cs-fixer:
      config_file: ".php-cs-fixer.custom.php"
```

- `config_file` is read from the project-root and `config/` files only, not from `~/.quality-tools.yaml`.
- The path is relative to the project root.
- A path that does not exist is ignored; qt then uses auto-discovery or the shipped configuration.

#### Which Tool Configuration Is Used

1. The `--config` option of the command
2. `config_file` in the YAML configuration
3. An auto-discovered tool configuration file
4. The configuration shipped with this package (for Rector and Fractor selected by `tools.<tool>.level`)

A project's tool configuration file replaces only the shipped tool configuration. qt still passes the scan paths, the exclude paths and, for PHPStan, `tools.phpstan.level` and `tools.phpstan.memory_limit` to the tool. Custom Rector, Fractor and PHP CS Fixer configurations apply the exclude paths only if they read them; see [How Exclude Paths Are Applied](configuration/reference.md#how-exclude-paths-are-applied).

### Configuration Usage Examples

#### Global User Configuration

Defaults for all your projects:

```yaml
# ~/.quality-tools.yaml
quality-tools:
  project:
    php_version: "8.4"

  tools:
    phpstan:
      level: 6
      memory_limit: "2G"

  paths:
    exclude:
      - ".git/"
```

#### Basic Project Configuration

```yaml
# project-root/.quality-tools.yaml
quality-tools:
  project:
    php_version: "8.4"  # Overrides the global value

  tools:
    rector:
      level: "typo3-13"

    phpstan:
      level: 8  # Overrides the global value

  paths:
    scan:
      - "packages/"
      - "src/"
    exclude:
      - "packages/legacy/"
```

#### Config Directory Configuration

```yaml
# project-root/config/quality-tools.yaml
quality-tools:
  tools:
    phpstan:
      level: 5

  paths:
    exclude:
      - "legacy/"  # Added to the other exclude paths
```

Note that a project-root file overrides single values of this file: with both examples above, PHPStan runs at level 8.

#### Tool-Specific Configuration

When the YAML options are not sufficient, provide a tool configuration file:

```php
<?php
// project-root/rector.php
use Rector\Config\RectorConfig;
use Rector\ValueObject\PhpVersion;

return RectorConfig::configure()
    ->withPhpVersion(PhpVersion::PHP_84)
    ->withRules([
        // Project-specific Rector configuration
    ]);
```

### Environment Variable Interpolation

Values in the YAML files can contain placeholders for environment variables:

```yaml
quality-tools:
  project:
    name: "${PROJECT_NAME:-default-project}"
    php_version: "${PHP_VERSION:-8.4}"

  tools:
    phpstan:
      memory_limit: "${PHPSTAN_MEMORY:-2G}"
      level: ${PHPSTAN_LEVEL:-6}

  paths:
    scan:
      - "${SCAN_PATH:-src/}"
      - "packages/"
```

- The placeholders are replaced as text before the YAML is parsed.
- `${VAR:-default}` and `${VAR:default}` use the default if the variable is not set.
- `${VAR}` becomes an empty string if the variable is not set.
- Leave placeholders for numbers and booleans unquoted.
- Only the variables listed in [Allowed Variables](configuration/environment-variables.md#allowed-variables) can be used.

### Configuration Management Commands

#### Configuration Show Command

Displays the merged configuration:

```bash
# Show current configuration as YAML
vendor/bin/qt config:show

# Show configuration as JSON
vendor/bin/qt config:show --format=json

# Also list the configuration files that were read
vendor/bin/qt config:show -v
```

#### Configuration Validate Command

```bash
vendor/bin/qt config:validate
vendor/bin/qt config:validate -v
```

`config:validate` runs only if a configuration file exists in the project root (`.quality-tools.yaml`, `quality-tools.yaml` or `quality-tools.yml`). Otherwise it prints "No YAML configuration file found in project root." and exits with 0. It does not report files in `config/` or `~/.quality-tools.yaml` that were skipped because they are invalid; use `config:show -v` for those.

#### Configuration Initialize Command

Creates a `.quality-tools.yaml` in the project root:

```bash
# Create initial configuration file
vendor/bin/qt config:init

# Use specific project template
vendor/bin/qt config:init --template=typo3-extension
vendor/bin/qt config:init --template=typo3-site-package
vendor/bin/qt config:init --template=typo3-distribution
vendor/bin/qt config:init --template=default

# Overwrite an existing configuration file
vendor/bin/qt config:init --force
```

**Available Templates:**
- `typo3-extension`: TYPO3 extensions
- `typo3-site-package`: TYPO3 site packages
- `typo3-distribution`: TYPO3 distributions
- `default`: general purpose configuration

## Runtime Configuration

### Project Root

qt determines the project root in this order:

1. `QT_PROJECT_ROOT`, if it is an existing directory
2. The nearest directory with a `composer.json`, starting from the current working directory and searching upward (any Composer project; there is no TYPO3 check)
3. Otherwise the command stops with an error

```bash
# From project root - uses the current directory
/path/to/project$ vendor/bin/qt lint:phpstan

# From a subdirectory without composer.json - searches upward
/path/to/project/var$ ../vendor/bin/qt lint:phpstan

# With explicit project root
/anywhere$ QT_PROJECT_ROOT=/path/to/project /path/to/project/vendor/bin/qt lint:phpstan
```

Inside a package with its own `composer.json`, that package is taken as the project root. Set `QT_PROJECT_ROOT` in that case. See [Project Detection](project-detection.md).

## Integration Examples

### Development Environment

```bash
# ~/.bashrc or ~/.zshrc
export QT_PROJECT_ROOT=/var/www/myproject
```

### CI/CD Integration

```yaml
# GitHub Actions example
env:
  QT_PROJECT_ROOT: ${{ github.workspace }}

steps:
  - name: Run Quality Tools
    run: vendor/bin/qt lint:phpstan
```

```yaml
# GitLab CI example
variables:
  QT_PROJECT_ROOT: $CI_PROJECT_DIR

script:
  - vendor/bin/qt lint:phpstan
```

### Docker Integration

```dockerfile
# Dockerfile
ENV QT_PROJECT_ROOT=/var/www/html
```

```bash
docker run \
  -e QT_PROJECT_ROOT=/app \
  myimage vendor/bin/qt lint:phpstan
```

```yaml
# docker-compose.yml
services:
  web:
    environment:
      - QT_PROJECT_ROOT=/var/www/html
```

## Configuration Troubleshooting

### Common Issues

1. **Configuration not found**: `config:show -v` lists the files that were read. Check the file names and the detected project root.
2. **Unexpected values**: several files may set the same key; check the merge order above.
3. **A file has no effect**: it may be invalid and skipped; `config:show -v` lists such files.
4. **Environment variables are not replaced**: only allowed variables can be used, see [Allowed Variables](configuration/environment-variables.md#allowed-variables).

### Debug Commands

```bash
# Show configuration and the files that were read
vendor/bin/qt config:show -v

# Validate the project-root configuration file
vendor/bin/qt config:validate -v

# Show configuration as JSON
vendor/bin/qt config:show --format=json
```

## Best Practices

1. **Global defaults**: put personal preferences in `~/.quality-tools.yaml`.
2. **One project file**: use one configuration file in the project root and override only what differs from the defaults.
3. **Tool configuration files**: use them only when the YAML options are not sufficient.
4. **Version control**: commit the project configuration files.

### Migration Guide

#### From Tool-Specific to Unified Configuration

1. **Assess current setup**: identify existing tool configuration files.
2. **Plan configuration**: decide which settings can be expressed in `.quality-tools.yaml`.
3. **Create unified config**: set up `.quality-tools.yaml` with your settings.
4. **Test**: compare the results of the tools before and after.
5. **Clean up**: remove tool configuration files that are no longer needed.
