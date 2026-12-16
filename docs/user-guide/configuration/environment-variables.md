# Environment Variables Guide

This guide covers placeholders for environment variables in the YAML configuration file and the environment variables that qt reads itself.

## Overview

Placeholders allow you to:
- Use different settings per environment (development, CI) with one configuration file
- Change single values, such as the PHPStan level, without editing the file

Only a fixed set of variable names can be used in placeholders, see [Allowed Variables](#allowed-variables).

## Syntax

| Syntax | Description |
|--------|-------------|
| `${VAR}` | Value of `VAR` |
| `${VAR:-default}` | Value of `VAR`, or `default` if `VAR` is not set |
| `${VAR:default}` | Same as `${VAR:-default}` |

Variable names must consist of upper-case letters, digits and underscores. Other placeholders, such as `${my_var}`, are left unchanged.

### Behaviour

| Case | Result |
|------|--------|
| Allowed variable, set | Its value |
| Allowed variable, not set, with default | The default |
| Allowed variable, not set, without default | An empty string |
| Variable not allowed, without default | Error: `Access to environment variable "VAR" is not allowed for security reasons. Only allowlisted variables can be used in configuration.` |
| Variable not allowed, with default | The default is always used, even if the variable is set |

An empty string can still make the configuration invalid. For example, `name: "${PROJECT_NAME}"` with `PROJECT_NAME` not set fails with `quality-tools.project.name: Must be at least 1 characters long`.

A value that contains `../`, `${...}`, `$(...)`, backticks, a pipe to a command or a redirect to a path is rejected with `Environment variable "VAR" contains potentially unsafe content`.

### Values Are Inserted as Text

Placeholders are replaced in the text of the file before the YAML is parsed. As a consequence:

- The type of the value is decided by YAML. Leave placeholders for numbers and booleans unquoted, so that YAML reads them as numbers and booleans. A quoted placeholder such as `level: "${PHPSTAN_LEVEL:-6}"` gives the string `"6"`.
- For boolean keys, only `true` and `false` are valid values. `yes`, `on` or `True` fail the validation with `String value found, but a boolean is required`.
- Placeholders are also replaced inside YAML comments. A comment that contains `${VAR}` with a variable that is not allowed causes the error above.

```yaml
quality-tools:
  project:
    php_version: "${PHP_VERSION:-8.3}"      # String: keep the quotes

  tools:
    phpstan:
      level: ${PHPSTAN_LEVEL:-6}            # Number: no quotes
      memory_limit: "${PHPSTAN_MEMORY:-1G}"
```

## Allowed Variables

Only the following names are read in placeholders. All other names are treated as described in [Behaviour](#behaviour).

| Group | Variables |
|-------|-----------|
| User | `HOME`, `USER`, `USERNAME` |
| Quality tools | `QT_PROJECT_ROOT`, `QT_VENDOR_DIR`, `QT_DEBUG_TEMP_FILES` |
| PHP | `PHP_MEMORY_LIMIT`, `PHP_VERSION`, `PHP_BINARY` |
| CI indicators | `CI`, `GITHUB_ACTIONS`, `GITLAB_CI`, `JENKINS_URL`, `TRAVIS`, `CIRCLECI` |
| Project paths | `PROJECT_ROOT`, `BUILD_DIR`, `VENDOR_DIR`, `VAR_PATH`, `VENDOR_PATH`, `NODE_MODULES_PATH` |
| Scan paths | `SCAN_PATH`, `PRIMARY_SCAN_PATH`, `SECONDARY_SCAN_PATH`, `TERTIARY_SCAN_PATH` |
| Tool configuration files | `PHPSTAN_CONFIG_PATH`, `RECTOR_CONFIG_PATH`, `PHP_CS_FIXER_CONFIG_PATH`, `FRACTOR_CONFIG_PATH` |
| Project | `PROJECT_NAME`, `TYPO3_VERSION` |
| PHPStan | `PHPSTAN_LEVEL`, `PHPSTAN_MEMORY`, `PHPSTAN_ENABLED`, `MEMORY_LIMIT` |
| Rector | `RECTOR_LEVEL`, `RECTOR_ENABLED`, `RECTOR_DRY_RUN` |
| PHP CS Fixer | `PHP_CS_FIXER_ENABLED`, `PHP_CS_FIXER_PRESET`, `PHP_CS_FIXER_CACHE` |
| Output and performance | `OUTPUT_VERBOSITY`, `OUTPUT_COLORS`, `PARALLEL_ENABLED`, `MAX_PROCESSES`, `CACHE_ENABLED` |

The list also contains a few names that are only used by the test suite of this package; they are not listed here. The names are not bound to a key: `PHPSTAN_LEVEL` can be used anywhere in the file. Some keys that these names suggest currently have no effect, for example `tools.<tool>.enabled`, `output.*`, `performance.*`, `tools.rector.dry_run`, `tools.php-cs-fixer.preset` and `tools.php-cs-fixer.cache`. See the [Configuration Reference](reference.md).

## Basic Usage Examples

### Simple Variable Substitution

```yaml
quality-tools:
  project:
    php_version: "${PHP_VERSION}"
```

**Environment:**
```bash
export PHP_VERSION="8.3"
```

### Variables with Defaults

```yaml
quality-tools:
  project:
    php_version: "${PHP_VERSION:-8.3}"

  tools:
    phpstan:
      level: ${PHPSTAN_LEVEL:-6}
      memory_limit: "${PHPSTAN_MEMORY:-1G}"
```

This configuration works without any environment variables set, using the default values.

### Scan Paths

```yaml
quality-tools:
  paths:
    scan:
      - "${PRIMARY_SCAN_PATH:-packages/}"
      - "${SECONDARY_SCAN_PATH:-config/system/}"

  tools:
    phpstan:
      paths:
        scan:
          - "${PRIMARY_SCAN_PATH:-packages/}"
          - "${TERTIARY_SCAN_PATH:-Tests/}"
```

Do not use a placeholder without default for an optional list entry: if the variable is not set, the entry is an empty string.

## Environment-Specific Configurations

**Configuration:**
```yaml
quality-tools:
  tools:
    rector:
      level: "${RECTOR_LEVEL:-typo3-13}"

    phpstan:
      level: ${PHPSTAN_LEVEL:-6}
      memory_limit: "${PHPSTAN_MEMORY:-1G}"
```

**Development (.env.development):**
```bash
PHPSTAN_LEVEL="5"
PHPSTAN_MEMORY="512M"
```

**CI (.env.ci):**
```bash
PHPSTAN_LEVEL="8"
PHPSTAN_MEMORY="2G"
```

**GitLab CI:**
```yaml
variables:
  PHPSTAN_LEVEL: "8"
  PHPSTAN_MEMORY: "2G"
```

**GitHub Actions:**
```yaml
env:
  PHPSTAN_LEVEL: "8"
  PHPSTAN_MEMORY: "2G"
```

## Working with .env Files

qt does not read `.env` files. Export the variables in the shell before running qt:

```bash
# Method 1: Export all assignments of the file
set -a
source .env.development
set +a
vendor/bin/qt config:show

# Method 2: Pass the variables to a single command
env $(cat .env.ci | xargs) vendor/bin/qt lint:phpstan
```

A plain `source .env.development` without `set -a` only sets shell variables; they are not passed to qt.

Several files can be combined, the later one overrides the earlier one:

```bash
set -a
source .env.base
source .env.development
set +a
```

## Docker Integration

### Docker Compose

```yaml
# docker-compose.yml
services:
  quality-tools:
    image: php:8.3-cli
    environment:
      - PHPSTAN_LEVEL=6
      - PHPSTAN_MEMORY=1G
    volumes:
      - .:/app
    working_dir: /app
    command: vendor/bin/qt lint:phpstan
```

### Dockerfile

```dockerfile
FROM php:8.3-cli

ENV PHPSTAN_LEVEL="6"
ENV PHPSTAN_MEMORY="1G"

COPY . /app
WORKDIR /app

# Install dependencies, including the dev requirements
RUN composer install

CMD ["vendor/bin/qt", "lint:phpstan"]
```

## Variables Read by qt

Apart from the placeholders, qt reads these environment variables itself:

| Variable | Effect |
|----------|--------|
| `QT_PROJECT_ROOT` | Project root to use instead of the detected one. Must be an existing directory. |
| `COMPOSER_VENDOR_DIR` | Vendor directory, absolute or relative to the project root. Used if it exists and is valid for the project. |
| `QT_DEBUG_TEMP_FILES` | `1` logs the creation of temporary configuration files. |
| `QT_DEBUG` | `true` prints a stack trace for unexpected errors. |

## Debugging Environment Variables

```bash
# Check that the variable is exported
printenv PHPSTAN_LEVEL

# Show the configuration after substitution
vendor/bin/qt config:show

# Show it as JSON, also to check the value types
vendor/bin/qt config:show --format=json
```

### Common Issues and Solutions

1. **"Access to environment variable ... is not allowed"**

   The name is not in [Allowed Variables](#allowed-variables). Use an allowed name. Check also YAML comments for placeholders.

2. **The variable is set, but the default is used**

   The name is not in [Allowed Variables](#allowed-variables), or the variable is not exported (see [Working with .env Files](#working-with-env-files)).

3. **"String value found, but a boolean is required" or "... an integer is required"**

   Remove the quotes around the placeholder, and use `true` or `false` for booleans and digits for numbers (`6`, not `six`).

4. **"Must be at least 1 characters long" or a pattern error**

   An allowed variable without default is not set and was replaced by an empty string. Set the variable or add a default.

## Documenting Variables

List the variables a configuration uses at the top of the file. Do not write placeholders in these comments, they are replaced as well:

```yaml
# .quality-tools.yaml
# Environment variables used:
# - PHPSTAN_LEVEL: PHPStan analysis level (default: 6)
# - PHPSTAN_MEMORY: PHPStan memory limit (default: 1G)

quality-tools:
  tools:
    phpstan:
      level: ${PHPSTAN_LEVEL:-6}
      memory_limit: "${PHPSTAN_MEMORY:-1G}"
```

Provide an example file for your team:

```bash
# .env.example
PHPSTAN_LEVEL="6"
PHPSTAN_MEMORY="1G"
```
