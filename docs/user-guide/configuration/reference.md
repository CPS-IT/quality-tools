# Configuration Reference

This document provides a complete reference for all configuration options available in the unified YAML configuration system.

## Configuration File Locations

The configuration loader searches for configuration files in the following order:

1. `.quality-tools.yaml` (preferred)
2. `quality-tools.yaml` (alternative)
3. `quality-tools.yml` (alternative)

## Configuration Hierarchy

Configuration sources are applied in the following order (highest to lowest priority):

1. **Command Line Arguments** - Highest priority
2. **Project Root Configuration** - `quality-tools.yaml` in project root
3. **Config Directory Configuration** - `quality-tools.yaml` in `config/` directory
4. **Tool-Specific Project Configuration** - Tool config files in the project root
5. **Tool-Specific Config Directory** - Tool config files in `config/` directory
6. **Package Configuration** - `quality-tools.yaml` in package directories
7. **Global User Configuration** - `~/.quality-tools.yaml` in user's home directory
8. **Package Defaults** - Lowest priority

This hierarchical system allows for flexible configuration management while maintaining clear precedence rules. Higher priority sources override lower priority sources for the same configuration options.

## Complete Configuration Schema

```yaml
quality-tools:
  # Project Information
  project:
    name: string                    # Project name (optional)
    php_version: string             # PHP version (e.g., "8.3")
    typo3_version: string           # TYPO3 version (e.g., "13.4")

  # Path Configuration
  paths:
    scan:                           # Directories and patterns to analyze
      - string                      # Paths, glob patterns, or vendor namespaces
    exclude:                        # Directories and patterns to exclude
      - string                      # Paths, glob patterns, or vendor namespaces
    additional:                     # Additional paths to include (Feature 013)
      - string                      # Extra patterns beyond scan paths
    exclude_patterns:               # Advanced exclusion patterns (Feature 013)
      - string                      # Complex exclusion patterns
    tool_overrides:                 # Tool-specific path overrides (Feature 013)
      tool_name:                    # Override paths for specific tools
        additional:                 # Tool-specific additional paths
          - string                  # Paths specific to this tool
        exclude:                    # Tool-specific exclusions
          - string                  # Exclusions specific to this tool

  # Tool Configuration
  tools:
    rector:
      enabled: boolean              # Enable/disable Rector
      level: string                 # Rector level: "typo3-13" or "typo3-14" (default: "typo3-13")
      config_file: string           # Custom configuration file path
      php_version: string           # Override project PHP version
      dry_run: boolean              # Always run in dry-run mode
      paths:                        # Tool-specific path overrides
        scan:                       # Replaces the global scan paths for this tool
          - string                  # Path patterns specific to this tool
        exclude:                    # Added to paths.exclude for this tool
          - string                  # Exclusion patterns specific to this tool

    fractor:
      enabled: boolean              # Enable/disable Fractor
      level: string                 # Rule set: typo3-13 or typo3-14
      config_file: string           # Custom configuration file path
      indentation: integer          # Indentation spaces (1-8)
      skip_files:                   # Files to skip
        - string                    # File pattern
      paths:                        # Tool-specific path overrides
        scan:                       # Replaces the global scan paths for this tool
          - string                  # Path patterns specific to this tool
        exclude:                    # Added to paths.exclude for this tool
          - string                  # Exclusion patterns specific to this tool

    phpstan:
      enabled: boolean              # Enable/disable PHPStan
      level: integer                # Analysis level (0-9)
      config_file: string           # Custom configuration file path
      memory_limit: string          # Memory limit (e.g., "1G", "512M")
      paths:                        # Tool-specific path overrides
        scan:                       # Replaces the global scan paths for this tool
          - string                  # Path patterns specific to this tool
        exclude:                    # Added to paths.exclude for this tool
          - string                  # Exclusion patterns specific to this tool

    php-cs-fixer:
      enabled: boolean              # Enable/disable PHP CS Fixer
      preset: string                # Preset: "typo3", "psr12", "symfony"
      config_file: string           # Custom configuration file path
      cache: boolean                # Enable caching
      paths:                        # Tool-specific path overrides
        scan:                       # Replaces the global scan paths for this tool
          - string                  # Path patterns specific to this tool
        exclude:                    # Added to paths.exclude for this tool
          - string                  # Exclusion patterns specific to this tool

    typoscript-lint:
      enabled: boolean              # Enable/disable TypoScript Lint
      config_file: string           # Custom configuration file path
      indentation: integer          # Indentation spaces (1-8)
      ignore_patterns:              # Patterns to ignore
        - string                    # Pattern
      paths:                        # Tool-specific path overrides
        scan:                       # Replaces the global scan paths for this tool
          - string                  # Path patterns specific to this tool
        exclude:                    # Added to paths.exclude for this tool
          - string                  # Exclusion patterns specific to this tool

    composer-normalize:
      enabled: boolean              # Enable/disable Composer Normalize
      paths:                        # Tool-specific path overrides
        scan:                       # Directories searched for composer.json files
          - string                  # Replaces the global scan paths for this tool

  # Output Configuration
  output:
    verbosity: string               # "quiet", "normal", "verbose", "debug"
    colors: boolean                 # Enable colored output
    progress: boolean               # Show progress indicators

  # Performance Configuration
  performance:
    parallel: boolean               # Enable parallel processing
    max_processes: integer          # Maximum processes (1-16)
    cache_enabled: boolean          # Enable caching
```

## Configuration Sections

### Project Section

The `project` section defines basic project information that affects tool behavior.

| Option          | Type   | Default | Description                               |
|-----------------|--------|---------|-------------------------------------------|
| `name`          | string | null    | Project name for identification           |
| `php_version`   | string | "8.3"   | Target PHP version (affects Rector rules) |
| `typo3_version` | string | "13.4"  | Target TYPO3 version (affects tool rules) |

**Example:**
```yaml
quality-tools:
  project:
    name: "my-typo3-extension"
    php_version: "8.3"
    typo3_version: "13.4"
```

### Paths Section

The `paths` section defines which directories to scan and exclude during analysis. All path patterns support glob patterns and vendor namespaces for flexible configuration.

#### Basic Path Configuration

| Option    | Type  | Default                                                                                              | Description                                                                        |
|-----------|-------|------------------------------------------------------------------------------------------------------|------------------------------------------------------------------------------------|
| `scan`    | array | ["packages/", "config/system/"]                                                                      | Directories and patterns to analyze (supports glob patterns and vendor namespaces) |
| `exclude` | array | ["var/", "vendor/", "public/", "_assets/", "fileadmin/", "typo3/", "Tests/", "tests/", "typo3conf/"] | Directories and patterns to exclude (supports glob patterns and vendor namespaces) |

#### How Scan Paths Are Resolved

- `paths.scan` set in your configuration **replaces** the default scan paths
  (`packages/`, `config/system/`). The defaults only apply when no configuration
  file sets `paths.scan`. To keep a default path, list it explicitly.
- If several of your configuration files set `paths.scan` (for example
  `~/.quality-tools.yaml` and the project's `.quality-tools.yaml`), their lists
  are combined and duplicates are removed.
- `tools.<tool>.paths.scan` replaces the global scan paths for that tool only.
- Paths are resolved relative to the project root. Paths that do not exist are
  skipped.
- A directory entry (for example `packages/`) means everything below that
  directory, recursively, for all tools.
- A glob entry (for example `packages/*/` or `packages/*/composer.json`) selects
  the matching directories or files. Each match is then handled like a
  directory or file entry. This applies to `paths.scan` and to
  `tools.<tool>.paths.scan` alike.
- Neither form adds the project root itself.
- A glob entry that matches nothing is ignored, and the command prints a
  warning naming the pattern, for example
  `Warning: Scan path pattern "src/*/" matches no file or directory and is ignored.`
  A directory entry that does not exist is skipped without a warning.
- If none of your configured scan paths exists, the command stops with an error
  that lists them, and the tool is not run. This applies to
  `tools.<tool>.paths.scan` and to a `paths.scan` that differs from the
  defaults. If you rely on the defaults and neither `packages/` nor
  `config/system/` exists, the tools fall back to their own default (the
  project root for Rector, PHP CS Fixer and Fractor, the paths of the neon
  configuration for PHPStan).
- Glob patterns are expanded with PHP `glob()`. `**` is not recursive: it
  matches like a single `*`, so `src/**/*.php` matches only PHP files exactly
  one directory below `src/`. To scan a directory recursively, use the
  directory entry (`src/`).
- `paths.exclude` is combined with the default exclude paths, it does not
  replace them.

**Example:** analyse only two extensions instead of `packages/` and `config/system/`:

```yaml
quality-tools:
  paths:
    scan:
      - "packages/my_sitepackage/"
      - "packages/my_extension/"
```

Use `vendor/bin/qt config:show` to see the resulting scan paths.

#### Advanced Path Configuration (Feature 013)

| Option             | Type   | Default | Description                                                      |
|--------------------|--------|---------|------------------------------------------------------------------|
| `additional`       | array  | []      | Additional paths to include beyond standard scan paths           |
| `exclude_patterns` | array  | []      | Advanced exclusion patterns with complex matching rules          |
| `tool_overrides`   | object | {}      | Tool-specific path configurations that override global settings |

**Default Scan Paths for Different Project Types:**

- **TYPO3 Extension**: `["Classes/", "Configuration/", "Tests/"]`
- **Site Package**: `["packages/", "config/"]`
- **Distribution**: `["packages/", "config/system/", "config/sites/"]`

**Path Pattern Types:**

1. **Direct Paths**: Simple directory paths (e.g., `"src/"`, `"app/Classes/"`), scanned recursively
2. **Glob Patterns**: Wildcard patterns (e.g., `"packages/*/Classes"`, `"packages/*/composer.json"`); `**` is not recursive, see [How Scan Paths Are Resolved](#how-scan-paths-are-resolved)
3. **Vendor Namespaces**: Vendor package patterns (e.g., `"cpsit/*"`, `"fr/*/Classes"`)
4. **Exclusion Patterns**: Patterns to exclude (e.g., `"packages/legacy/"`, `"packages/*/Tests/"`)

#### How Exclude Paths Are Applied

- Exclude entries are relative to the project root. `Tests/` excludes
  `<project root>/Tests` only, not `Tests/` folders inside packages. To exclude
  those, use a pattern such as `packages/*/Tests/`.
- Entries with `*`, `?` or `[` are fnmatch patterns; other entries are skipped
  if they do not exist.
- `paths.exclude` and `tools.<tool>.paths.exclude` are combined for that tool.
- An entry that contains a scan path is ignored for that run, so the default
  `vendor/` does not remove an explicitly scanned `vendor/cpsit/*`.
- qt hands the exclusions to each tool: Rector, Fractor and PHP CS Fixer get them
  through the environment variable `QT_EXCLUDE_PATHS` (read by the shipped
  configurations), PHPStan through `excludePaths` in a temporary configuration,
  and for TypoScript Lint the scan paths are split around the excluded
  directories.
- Custom Rector, Fractor or PHP CS Fixer configurations of a project only apply
  the exclusions if they read them, e.g. in a Rector configuration:

```php
use Cpsit\QualityTools\Tool\ExcludePaths;

return RectorConfig::configure()
    ->withSkip([...ExcludePaths::fromEnvironment()]);
```

See [ADR-0007](../../architecture/0007-apply-exclude-paths-per-tool.md) for the
reasoning.

#### Feature 013: Advanced Path Configuration

Feature 013 introduces enhanced path configuration capabilities with two approaches for tool-specific customization:

**1. Centralized Tool Overrides (`tool_overrides`)**:
- Define all tool-specific paths in the central `paths.tool_overrides` section
- Better overview of all path configurations in one place
- More explicit about which tools have custom paths

**2. Legacy Tool-Specific Paths**:
- Define paths within each tool's configuration under `tools.{tool}.paths`
- Maintains backward compatibility
- Tools can override global scan/exclude paths individually

Both approaches are supported, but Feature 013's `tool_overrides` provides better organization for complex projects with multiple tool-specific path requirements.

**Basic Example:**
```yaml
quality-tools:
  paths:
    scan:
      - "packages/"
      - "config/system/"
    exclude:
      - "var/"
      - "vendor/"
      - "public/"
```

**Advanced Example with Glob Patterns and Vendor Namespaces:**
```yaml
quality-tools:
  paths:
    scan:
      - "packages/"                       # Standard packages directory
      - "config/system/"                  # System configuration
      - "src/**/*.php"                    # Custom source directory
      - "vendor/cpsit/*"                  # CPSIT vendor packages
      - "vendor/fr/*"                     # FR vendor packages
      - "custom-extensions/*/Classes/"    # Custom extension location
    exclude:
      - "var/"                            # Cache and temporary files
      - "vendor/"                         # Most vendor packages
      - "packages/legacy/*"               # Exclude legacy packages
      - "vendor/*/Tests/"                 # Exclude all vendor tests
      - "*.backup"                        # Exclude backup files
```

**Advanced Path Configuration with Feature 013:**
```yaml
quality-tools:
  paths:
    # Standard paths
    scan:
      - "packages/"
      - "config/system/"
    exclude:
      - "var/"
      - "vendor/"

    # Advanced Feature 013 configuration
    additional:
      - "custom-extensions/"              # Additional paths beyond scan
      - "legacy-code/**/*.php"            # Include legacy code
      - "vendor/mycompany/*"              # Include specific vendor packages

    exclude_patterns:
      - "**/*.backup"                     # Advanced exclusion patterns
      - "*/tmp/**"                        # Exclude all tmp directories
      - "packages/*/Tests/Fixtures/*"     # Complex nested exclusions

    tool_overrides:
      rector:
        additional:
          - "scripts/**/*.php"            # Rector-specific additional paths
          - "config/rector/*.php"         # Rector config files
        exclude:
          - "packages/legacy/*"           # Rector-specific exclusions

      phpstan:
        additional:
          - "Tests/**/*.php"              # Include tests for PHPStan only
          - "spec/**/*.php"               # Include spec files
        exclude:
          - "packages/experimental/*"     # Exclude experimental for PHPStan

      fractor:
        additional:
          - "config/sites/*/setup.typoscript"  # TypoScript for Fractor
          - "Resources/Private/*.typoscript"   # Template TypoScript
```

**Tool-Specific Path Overrides (Legacy Method):**
```yaml
quality-tools:
  paths:
    scan:
      - "packages/"
      - "config/system/"
    exclude:
      - "var/"
      - "vendor/"

  tools:
    rector:
      paths:
        scan:
          - "config/rector/*.php"         # Rector-specific configs
          - "scripts/**/*.php"            # Include scripts for Rector

    fractor:
      paths:
        scan:
          - "config/sites/*/setup.typoscript"

    phpstan:
      paths:
        scan:
          - "Tests/**/*.php"              # Include tests in PHPStan
        exclude:
          - "packages/experimental/*"     # Exclude experimental code
```

### Tools Section

Each tool can be individually configured with its specific options.

#### Rector Configuration

| Option        | Type    | Default             | Description                                           |
|---------------|---------|---------------------|-------------------------------------------------------|
| `enabled`     | boolean | true                | Enable/disable Rector                                 |
| `level`       | string  | "typo3-13"          | TYPO3 version target: `"typo3-13"` or `"typo3-14"`.  Selects `config/rector-typo3-{level}.php`. |
| `php_version` | string  | project.php_version | Override PHP version for rules                        |
| `dry_run`     | boolean | false               | Always run in dry-run mode                            |
| `paths`       | object  | {}                  | Tool-specific path overrides                          |

**Example:**
```yaml
quality-tools:
  tools:
    rector:
      enabled: true
      level: "typo3-13"
      php_version: "8.4"
      dry_run: false
      paths:
        scan:
          - "scripts/**/*.php"           # Include scripts for Rector
        exclude:
          - "packages/legacy/*"          # Exclude legacy code
```

#### Fractor Configuration

| Option        | Type    | Default | Description                            |
|---------------|---------|---------|----------------------------------------|
| `enabled`     | boolean | true    | Enable/disable Fractor                 |
| `level`       | string  | typo3-14 | Rule set: `typo3-13` or `typo3-14`    |
| `indentation` | integer | 2       | Number of spaces for indentation (1-8) |
| `paths`       | object  | {}      | Tool-specific path overrides           |

**Example:**
```yaml
quality-tools:
  tools:
    fractor:
      enabled: true
      level: "typo3-14"
      indentation: 2
      paths:
        scan:
          - "config/sites/*/setup.typoscript"  # Include site TypoScript
        exclude:
          - "packages/legacy/*"                # Exclude legacy packages
          - "Configuration/TCA/Overrides/*"    # Exclude TCA overrides
```

`level` selects the shipped configuration `config/fractor-typo3-13.php` or
`config/fractor-typo3-14.php`. A project's own `fractor.php` or `--config` takes
precedence.

#### PHPStan Configuration

| Option         | Type    | Default | Description                             |
|----------------|---------|---------|-----------------------------------------|
| `enabled`      | boolean | true    | Enable/disable PHPStan                  |
| `level`        | integer | 6       | Analysis level (0-9, higher = stricter) |
| `memory_limit` | string  | "1G"    | Memory limit (e.g., "512M", "2G")       |
| `paths`        | object  | {}      | Tool-specific path overrides            |

**Example:**
```yaml
quality-tools:
  tools:
    phpstan:
      enabled: true
      level: 8
      memory_limit: "2G"
      paths:
        scan:
          - "packages/"
          - "Tests/"
        exclude:
          - "packages/experimental/*"
```

#### PHP CS Fixer Configuration

| Option    | Type    | Default | Description                               |
|-----------|---------|---------|-------------------------------------------|
| `enabled` | boolean | true    | Enable/disable PHP CS Fixer               |
| `preset`  | string  | "typo3" | Code style preset (typo3, psr12, symfony) |
| `cache`   | boolean | true    | Enable result caching                     |
| `paths`   | object  | {}      | Tool-specific path overrides              |

**Example:**
```yaml
quality-tools:
  tools:
    php-cs-fixer:
      enabled: true
      preset: "typo3"
      cache: true
      paths:
        scan:
          - "scripts/**/*.php"               # Include scripts
        exclude:
          - "packages/experimental/*"        # Exclude experimental code
```

#### TypoScript Lint Configuration

| Option        | Type    | Default | Description                            |
|---------------|---------|---------|----------------------------------------|
| `enabled`     | boolean | true    | Enable/disable TypoScript Lint         |
| `indentation` | integer | 2       | Number of spaces for indentation (1-8) |
| `paths`       | object  | {}      | Tool-specific path overrides           |

**Example:**
```yaml
quality-tools:
  tools:
    typoscript-lint:
      enabled: true
      indentation: 2
      paths:
        scan:
          - "config/sites/*/*.typoscript"     # Include all site configs
        exclude:
          - "*.backup"                        # Exclude backup files
          - "packages/legacy/*"               # Exclude legacy packages
```

#### Composer Normalize Configuration

| Option    | Type    | Default | Description                           |
|-----------|---------|---------|---------------------------------------|
| `enabled` | boolean | true    | Enable/disable Composer Normalize     |
| `paths`   | object  | {}      | Tool-specific path overrides          |

`lint:composer` and `fix:composer` check these files:

- Without tool-specific paths: the `composer.json` in the project root, and
  every `composer.json` found recursively below the global scan paths. With the
  default scan paths this is the root file plus each package below `packages/`.
- With `tools.composer-normalize.paths.scan`: every `composer.json` found
  recursively below the listed directories. The project root is not added; list
  `./` to include it (this then also searches the whole project).
- With `--path`: every `composer.json` found recursively below that path.

Directories named `vendor` or `node_modules` and hidden directories are not
searched. Each file is checked once, even if several paths contain it.

**Example:**
```yaml
quality-tools:
  tools:
    composer-normalize:
      paths:
        scan:
          - "packages/"                       # Only the package composer.json files
```

### Output Section

Control the output behavior of all tools.

| Option      | Type    | Default  | Description                                      |
|-------------|---------|----------|--------------------------------------------------|
| `verbosity` | string  | "normal" | Output verbosity (quiet, normal, verbose, debug) |
| `colors`    | boolean | true     | Enable colored output                            |
| `progress`  | boolean | true     | Show progress indicators                         |

**Example:**
```yaml
quality-tools:
  output:
    verbosity: "verbose"
    colors: true
    progress: true
```

### Performance Section

Configure performance-related settings.

| Option          | Type    | Default | Description                       |
|-----------------|---------|---------|-----------------------------------|
| `parallel`      | boolean | true    | Enable parallel processing        |
| `max_processes` | integer | 4       | Maximum parallel processes (1-16) |
| `cache_enabled` | boolean | true    | Enable result caching             |

**Example:**
```yaml
quality-tools:
  performance:
    parallel: true
    max_processes: 8
    cache_enabled: true
```

## Environment Variables

All configuration values support environment variable interpolation using the `${VAR:-default}` syntax:

```yaml
quality-tools:
  project:
    name: "${PROJECT_NAME:-my-project}"
    php_version: "${PHP_VERSION:-8.3}"

  tools:
    phpstan:
      level: "${PHPSTAN_LEVEL:-6}"
      memory_limit: "${PHPSTAN_MEMORY:-1G}"
```

### Environment Variable Syntax

- `${VAR}` - Required variable (fails if not set)
- `${VAR:-default}` - Optional variable with default value
- `${VAR:default}` - Alternative syntax (same as above)

### Type Safety

Environment variables are automatically converted to the correct type:

- Strings remain as strings
- Integers are converted from string to int
- Booleans do accept: "true"/"false," "1"/"0," "yes"/"no"

## Validation

All configuration files are validated against a JSON Schema. Common validation errors include:

- **Invalid tool names**: Only recognized tools are allowed
- **Invalid option values**: Enum values must match exactly
- **Type mismatches**: Numbers must be numbers, booleans must be booleans
- **Range violations**: Values must be within allowed ranges
- **Pattern violations**: Strings must match required patterns

Use `qt config:validate` to check your configuration for errors.

## Complete Examples

### Minimal Configuration
```yaml
quality-tools:
  project:
    name: "my-project"
```

### TYPO3 Extension Configuration
```yaml
quality-tools:
  project:
    name: "my-extension"
    php_version: "8.3"
    typo3_version: "13.4"

  paths:
    scan:
      - "Classes/"
      - "Configuration/"
      - "Tests/"
    exclude:
      - "vendor/"
      - ".build/"

  tools:
    phpstan:
      level: 8
      memory_limit: "512M"

  performance:
    parallel: false
```

### Site Package Configuration
```yaml
quality-tools:
  project:
    name: "${PROJECT_NAME:-site-package}"
    php_version: "8.3"
    typo3_version: "13.4"

  paths:
    scan:
      - "packages/"
      - "config/"

  tools:
    rector:
      level: "typo3-13"
    fractor:
      indentation: 2
    phpstan:
      level: 6
      memory_limit: "${PHPSTAN_MEMORY:-1G}"

  performance:
    parallel: true
    max_processes: 4
```

### Development Environment Configuration
```yaml
quality-tools:
  project:
    name: "dev-environment"

  tools:
    rector:
      dry_run: true  # Always dry-run in development
    phpstan:
      level: 5       # Lower level for faster development

  output:
    verbosity: "verbose"
    progress: true

  performance:
    parallel: false  # Easier debugging without parallel processing
```

### CI/CD Configuration
```yaml
quality-tools:
  project:
    name: "${CI_PROJECT_NAME}"
    php_version: "${PHP_VERSION}"

  output:
    verbosity: "normal"
    colors: false    # No colors in CI logs
    progress: false  # No progress bars in CI

  performance:
    parallel: true
    max_processes: "${CI_MAX_PROCESSES:-8}"
    cache_enabled: false  # Fresh analysis in CI
```
