# Configuration Troubleshooting Guide

This guide helps you diagnose and fix common issues with the YAML configuration.

## Quick Diagnosis Commands

When encountering configuration issues, start with these diagnostic commands:

```bash
# Validate the configuration file in the project root
vendor/bin/qt config:validate

# Show the resolved configuration and the files it was loaded from
vendor/bin/qt config:show -v

# Show configuration in JSON format
vendor/bin/qt config:show --format=json

# Run a tool and show the paths and memory limit qt uses
vendor/bin/qt lint:phpstan --verbose
```

## Common Issues and Solutions

### 1. Configuration File Not Found

**Symptoms:**
- `config:validate` reports "No YAML configuration file found in project root."
- Tools use default settings instead of your configuration

**Diagnosis:**
```bash
# Check current directory
pwd
ls -la .quality-tools.yaml

# Show which files were loaded ("Source: ..." lines)
vendor/bin/qt config:show -v
```

**Solutions:**

1. **Initialize configuration file:**
   ```bash
   vendor/bin/qt config:init --template=typo3-site-package
   ```

2. **Check file naming:**
   - Use `.quality-tools.yaml` (preferred)
   - Alternative: `quality-tools.yaml`
   - Alternative: `quality-tools.yml`

3. **Check file location:**
   The configuration is read from the project root. Files with the same names
   in `config/` (for example `config/.quality-tools.yaml`) are also read, with
   lower precedence than the files in the project root. `config:validate` only
   checks the files in the project root; use `config:show -v` to see all
   loaded files.

   See [Project Detection](../project-detection.md) for how qt finds the
   project root.

### 2. Configuration Validation Errors

**Symptoms:**
- An error like:
  ```
  Unexpected Error: Configuration file error [/path/to/project/.quality-tools.yaml]: Failed to load YAML configuration: Configuration file error [/path/to/project/.quality-tools.yaml]: Invalid configuration:
  quality-tools.tools: The property php-stan is not defined and the definition does not allow additional properties
  ```
- Each line after "Invalid configuration:" names the property and the problem

**Diagnosis:**
```bash
vendor/bin/qt config:validate
```

**Common validation errors and fixes:**

#### Invalid Tool Names
```yaml
# WRONG
quality-tools:
  tools:
    php-stan:  # Should be "phpstan"
      level: 6
```

```yaml
# CORRECT
quality-tools:
  tools:
    phpstan:   # Correct tool name
      level: 6
```

#### Type Mismatches

The validator converts compatible values, so `level: "6"` and
`enabled: "true"` are accepted. Values that cannot be converted are reported:

```yaml
# WRONG
quality-tools:
  tools:
    phpstan:
      level: six   # "String value found, but an integer is required"
```

```yaml
# CORRECT
quality-tools:
  tools:
    phpstan:
      level: 6
```

#### Invalid Enum Values
```yaml
# WRONG
quality-tools:
  tools:
    rector:
      level: "typo3-10"  # Not a valid level

  output:
    verbosity: "loud"    # Not a valid verbosity level
```

```yaml
# CORRECT
quality-tools:
  tools:
    rector:
      level: "typo3-14"  # Valid: typo3-13, typo3-14

  output:
    verbosity: "verbose" # Valid: quiet, normal, verbose, very-verbose, debug
```

qt ships Rector and Fractor configurations for `typo3-13` and `typo3-14` only.
Other levels, including `typo3-11` and `typo3-12`, are rejected with
"Does not have a value in the enumeration". For older TYPO3 versions, use a
project's own `rector.php` (see the configuration reference).

#### Range Violations
```yaml
# WRONG
quality-tools:
  tools:
    phpstan:
      level: 15  # "Must have a maximum value less than or equal to 9"

  performance:
    max_processes: 50  # "Must have a maximum value less than or equal to 16"
```

```yaml
# CORRECT
quality-tools:
  tools:
    phpstan:
      level: 8   # Range: 0-9

  performance:
    max_processes: 8   # Range: 1-16
```

### 3. Environment Variable Issues

**Symptoms:**
- Error: `Access to environment variable "NAME" is not allowed for security reasons. Only allowlisted variables can be used in configuration.`
- A value is empty or uses the default although the variable is set

**Behaviour:**
- Only allowlisted variables can be used, see
  [Allowed Variables](environment-variables.md#allowed-variables).
- A variable that is not allowlisted causes the error above. If the
  reference has a default (`${NAME:-default}`), the default is used instead,
  even if the variable is set.
- An allowlisted variable that is not set becomes an empty string, or the
  default if one is given. This can lead to validation errors such as
  `quality-tools.project.name: Must be at least 1 characters long`.

**Diagnosis:**
```bash
# Check environment variables
echo $PROJECT_NAME
echo $PHPSTAN_LEVEL

# Check variable resolution in config
vendor/bin/qt config:show | grep -A 5 "project:"
```

**Solutions:**

1. **Unset variables:**
   ```bash
   # Set the variable
   export PROJECT_NAME="my-project"

   # Or add a default in YAML
   name: "${PROJECT_NAME:-default-project}"
   ```

2. **Variable syntax:**
   ```yaml
   # WRONG
   name: "$PROJECT_NAME"         # Missing braces, used as literal text
   name: "${PROJECT-NAME:-def}"  # Hyphens not allowed in variable names

   # CORRECT
   name: "${PROJECT_NAME}"           # Empty string if unset
   name: "${PROJECT_NAME:-default}"  # Default if unset
   ```

3. **Values that do not match the schema:**
   ```bash
   export PHPSTAN_LEVEL="six"       # Rejected: an integer is required
   export PHPSTAN_LEVEL="6"         # Accepted
   ```

### 4. YAML Syntax Errors

**Symptoms:**
- Error with the parser message and line number, for example
  `Failed to load YAML configuration: Indentation problem at line 4 (near " php_version: "8.3"").`

**Common YAML syntax issues:**

#### Indentation Errors
```yaml
# WRONG - Inconsistent indentation
quality-tools:
  project:
    name: "my-project"
   php_version: "8.3"  # Wrong indentation

  tools:
     phpstan:  # Wrong indentation
      level: 6
```

```yaml
# CORRECT - Consistent 2-space indentation
quality-tools:
  project:
    name: "my-project"
    php_version: "8.3"

  tools:
    phpstan:
      level: 6
```

#### Version Numbers

Quote version numbers. Unquoted, YAML reads them as numbers, so `8.10` would
become `8.1`:

```yaml
quality-tools:
  project:
    php_version: "8.3"
```

#### Lists
```yaml
# WRONG
quality-tools:
  paths:
    scan: packages/, config/  # A single string, not a list
```

```yaml
# CORRECT
quality-tools:
  paths:
    scan:
      - "packages/"
      - "config/"
```

`config:validate` does not report the string form; commands then fail with
`implode(): Argument #2 ($array) must be of type ?array, string given`.

### 5. Tool Behavior Issues

**Symptoms:**
- Tools not using configuration settings
- Unexpected tool behavior

**Diagnosis:**
```bash
# Check resolved configuration for specific tool
vendor/bin/qt config:show | grep -A 10 "phpstan:"

# Run tool with verbose output
vendor/bin/qt lint:phpstan --verbose
```

**Notes:**
- `tools.<tool>.enabled` is accepted but not read: a tool command runs even if
  `enabled: false` is set.
- The `output` and `performance` sections are accepted but not read by the
  tool commands.

**Solutions:**

1. **Tool not using configuration:**
   ```bash
   # Check for typos in tool names
   vendor/bin/qt config:validate
   ```

2. **Memory limit issues (PHPStan):**
   ```yaml
   quality-tools:
     tools:
       phpstan:
         memory_limit: "2G"  # Increase if analysis fails with memory errors
   ```
   For the other tools, qt calculates the memory limit; see
   [Memory Calculation](../optimization.md#memory-calculation).

3. **Path configuration issues:**
   ```yaml
   quality-tools:
     paths:
       scan:
         - "packages/"     # Ensure paths exist
         - "src/"          # Relative to project root
   ```
   See [Configuration Reference](reference.md) for the path options.

### 6. Performance Problems

**Symptoms:**
- Slow tool execution
- High memory usage

**Diagnosis:**
```bash
# Show the paths and memory limit qt uses
vendor/bin/qt lint:phpstan --verbose
```

**Solutions:**

1. **Reduce the scanned paths:**
   ```bash
   vendor/bin/qt lint:phpstan --path=packages/my_extension
   ```

2. **Adjust the PHPStan memory limit:**
   ```yaml
   quality-tools:
     tools:
       phpstan:
         memory_limit: "512M"
   ```

### 7. Global vs Project Configuration Issues

**Symptoms:**
- Configuration not behaving as expected
- Settings being overridden unexpectedly

**Diagnosis:**
```bash
# Show all configuration sources
vendor/bin/qt config:show -v

# Check for global configuration
ls -la ~/.quality-tools.yaml
cat ~/.quality-tools.yaml
```

**Configuration Precedence:**
1. Package defaults (lowest)
2. Global user config (`~/.quality-tools.yaml`)
3. Configuration in `config/` (`config/.quality-tools.yaml` and others)
4. Project config (`.quality-tools.yaml` in the project root)
5. Command line options (highest)

**Solutions:**

1. **Check global configuration:**
   ```bash
   # View global config if exists
   cat ~/.quality-tools.yaml

   # Remove if causing conflicts
   mv ~/.quality-tools.yaml ~/.quality-tools.yaml.backup
   ```

2. **Override global settings in project:**
   ```yaml
   # Project .quality-tools.yaml
   quality-tools:
     tools:
       phpstan:
         level: 6  # Overrides global setting
   ```

### 8. Custom Tool Configuration Files

**Symptoms:**
- Custom configuration file not being loaded
- Tool using default config instead of custom

**Diagnosis:**
```bash
# Check if custom config file exists
ls -la custom/rector.php

# Check resolved configuration
vendor/bin/qt config:show --format=json | grep config_file
```

**Order of configuration files for a tool:**
1. `--config` command line option
2. `tools.<tool>.config_file` in the YAML configuration
3. Auto-discovered file, for example `rector.php` or `phpstan.neon` in the
   project root
4. The configuration shipped with the package

**Common Problems:**

1. **File path is incorrect:**
   Relative paths are resolved against the project root; absolute paths also
   work. If the file does not exist, the setting is ignored.
   ```yaml
   quality-tools:
     tools:
       rector:
         config_file: "custom/rector.php"
   ```

2. **Config file syntax errors:**
   ```bash
   # Validate PHP syntax for PHP configs
   php -l custom/rector.php

   # Check YAML syntax for .quality-tools.yaml
   vendor/bin/qt config:validate
   ```

**Solutions:**

1. **Use relative paths:**
   ```yaml
   quality-tools:
     tools:
       rector:
         config_file: "config/custom/rector.php"
       phpstan:
         config_file: "phpstan-custom.neon"
   ```

2. **Verify file permissions:**
   ```bash
   # Ensure file is readable
   chmod 644 custom/rector.php
   ```

3. **Use command-line override for testing:**
   ```bash
   # Override all config discovery
   vendor/bin/qt lint:rector --config=custom/rector.php
   ```

## Debugging Workflows

### Complete Diagnostic Workflow

When facing configuration issues, follow this systematic approach:

```bash
# Step 1: Verify file exists and location
pwd
ls -la .quality-tools.* config/.quality-tools.* config/quality-tools.*

# Step 2: Validate syntax and schema
vendor/bin/qt config:validate

# Step 3: Check resolved configuration
vendor/bin/qt config:show -v

# Step 4: Test environment variables
echo $PROJECT_NAME
echo $PHPSTAN_LEVEL

# Step 5: Test specific tool
vendor/bin/qt lint:phpstan --verbose

# Step 6: Check for conflicts
ls -la ~/.quality-tools.yaml
```

### Isolation Testing

qt has no option to load a different YAML file. To test a configuration in
isolation, put it into an empty directory with a `composer.json` and point
`QT_PROJECT_ROOT` to it:

```bash
mkdir -p /tmp/qt-test
echo '{}' > /tmp/qt-test/composer.json
cat > /tmp/qt-test/.quality-tools.yaml << 'EOF'
quality-tools:
  project:
    name: "test-project"
  tools:
    phpstan:
      level: 6
EOF

QT_PROJECT_ROOT=/tmp/qt-test vendor/bin/qt config:validate
QT_PROJECT_ROOT=/tmp/qt-test vendor/bin/qt config:show
```

### Environment Variable Testing

```bash
# Use an allowlisted variable in the test configuration
cat > /tmp/qt-test/.quality-tools.yaml << 'EOF'
quality-tools:
  project:
    name: "${PROJECT_NAME:-default}"
EOF

# Check resolution
PROJECT_NAME="test-value" QT_PROJECT_ROOT=/tmp/qt-test vendor/bin/qt config:show
```

## Performance Troubleshooting

### Memory Issues

**Symptoms:**
- "Fatal error: Allowed memory size exhausted"
- Tools terminating unexpectedly

**Solutions:**
```yaml
quality-tools:
  tools:
    phpstan:
      memory_limit: "2G"  # Increase memory limit (PHPStan only)
```

For Rector, PHP CS Fixer and Fractor, reduce the scanned paths. See
[Memory Calculation](../optimization.md#memory-calculation).

### Disk I/O Issues

**Symptoms:**
- Slow file scanning

**Solutions:**
```yaml
quality-tools:
  paths:
    exclude:
      - "node_modules/"
      - ".git/"          # Added to the default exclude paths
```

## Getting Help

### Information to Collect

When seeking help, collect this information:

```bash
# System information
php --version
composer --version

# Configuration information
vendor/bin/qt config:show -v > config-debug.txt

# Error information
vendor/bin/qt config:validate > validation-debug.txt 2>&1
vendor/bin/qt lint:phpstan --verbose > tool-debug.txt 2>&1
```

### Environment Information

```bash
# Environment variables
env | grep -E '(PROJECT_|PHPSTAN_|RECTOR_|PHP_|TYPO3_)' > env-debug.txt

# File permissions
ls -la .quality-tools.* > permissions-debug.txt

# Project structure
find . -name "*.yaml" -o -name "*.yml" | head -20 > yaml-files.txt
```

### Common Support Questions

1. **Configuration not working:**
   - Share output of `vendor/bin/qt config:show -v`
   - Share the exact error message
   - Share your `.quality-tools.yaml` file

2. **Tool behavior issues:**
   - Share output of `vendor/bin/qt config:validate`
   - Share tool output with `--verbose` flag
   - Describe expected vs actual behavior

3. **Performance problems:**
   - Share system specifications (CPU, RAM)
   - Share the "Aggregated Project Analysis" lines of the tool output

## Prevention Tips

### Configuration Best Practices

1. **Always validate after changes:**
   ```bash
   vendor/bin/qt config:validate
   ```

2. **Use version control:**
   ```bash
   git add .quality-tools.yaml
   git commit -m "Add quality tools configuration"
   ```

3. **Document custom settings:**
   ```yaml
   # .quality-tools.yaml
   # Custom configuration for legacy project
   # PHPStan level lowered due to legacy code
   quality-tools:
     tools:
       phpstan:
         level: 4  # Normally 6, but legacy code needs lower level
   ```

4. **Test in different environments:**
   ```bash
   # Test without environment variables
   unset PROJECT_NAME
   vendor/bin/qt config:show

   # Test with different values
   export PROJECT_NAME="test-project"
   vendor/bin/qt config:show
   ```

### Maintenance

1. **Regular validation:**
   ```bash
   # Add to CI pipeline
   vendor/bin/qt config:validate
   ```

2. **Keep backups:**
   ```bash
   cp .quality-tools.yaml .quality-tools.yaml.backup
   ```

3. **Monitor for updates:**
   - Check for new configuration options in package updates
   - Review and update templates when needed
