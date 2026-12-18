# Configuration Reference

This document lists the options of the YAML configuration files, their defaults and their effect.

## Configuration File Locations

qt reads the following files, if they exist. Every existing file is read; they are not alternatives.

| Location                 | File names                                                                            |
|--------------------------|---------------------------------------------------------------------------------------|
| Home directory           | `~/.quality-tools.yaml`                                                               |
| `config/` of the project | `config/quality-tools.yaml`, `config/.quality-tools.yaml`, `config/quality-tools.yml` |
| Project root             | `quality-tools.yaml`, `.quality-tools.yaml`, `quality-tools.yml`                      |

`quality-tools.yaml` files in package directories (e.g. `packages/*/quality-tools.yaml`) are not read.

## Configuration Hierarchy

The sources are merged in this order; a later source overrides an earlier one:

1. **Package defaults**
2. **Global user configuration** - `~/.quality-tools.yaml`
3. **Config directory** - `config/quality-tools.yaml`, then `config/.quality-tools.yaml`, then `config/quality-tools.yml`
4. **Project root** - `quality-tools.yaml`, then `.quality-tools.yaml`, then `quality-tools.yml`
5. **Command line options** - `--config`, `--path`, and `--level` / `--memory-limit` of `lint:phpstan`

If several files exist in the same directory, the last one in the list wins.

Merge rules:

- Single values (strings, numbers, booleans) are replaced by the later source.
- Sections (`project`, `paths`, `tools`, `tools.<tool>`, `output`, `performance`) are merged key by key.
- Lists are combined across files and duplicates are removed. For `paths.scan` and `paths.exclude` see the next sections.
- Relative paths are resolved against the project root, regardless of which file sets them.

Each file is validated against the JSON schema. An invalid file is skipped if other configuration files exist (`qt config:show -v` lists it under "Some configuration files could not be loaded"); if it is the only file, the command stops with an error.

Tool configuration files such as `rector.php` or `phpstan.neon` are not merged into this configuration. They only replace the configuration shipped with this package for that tool, see [Tool Configuration Files](#tool-configuration-files).

## Complete Configuration Schema

```yaml
quality-tools:
  # Project Information
  project:
    name: string                    # Project name (informational)
    php_version: string             # PHP version (e.g., "8.3")
    typo3_version: string           # TYPO3 version (e.g., "14.0", informational)

  # Path Configuration
  paths:
    scan:                           # Directories and patterns to analyze
      - string                      # Paths or glob patterns, relative to the project root
    exclude:                        # Directories and patterns to exclude
      - string                      # Paths or glob patterns, relative to the project root

  # Tool Configuration
  tools:
    rector:
      enabled: boolean              # Currently has no effect
      level: string                 # "typo3-11" to "typo3-14" (default: "typo3-14")
      config_file: string           # Custom configuration file path
      php_version: string           # Override project PHP version
      dry_run: boolean              # Currently has no effect
      paths:                        # Tool-specific path overrides
        scan:                       # Replaces the global scan paths for this tool
          - string
        exclude:                    # Added to paths.exclude for this tool
          - string

    fractor:
      enabled: boolean              # Currently has no effect
      level: string                 # "typo3-13" or "typo3-14" (default: "typo3-14")
      config_file: string           # Custom configuration file path
      indentation: integer          # Currently has no effect
      paths:                        # Tool-specific path overrides (scan, exclude)

    phpstan:
      enabled: boolean              # Currently has no effect
      level: integer                # Analysis level (0-9)
      config_file: string           # Custom configuration file path
      memory_limit: string          # Memory limit (e.g., "1G", "512M")
      paths:                        # Tool-specific path overrides (scan, exclude)

    php-cs-fixer:
      enabled: boolean              # Currently has no effect
      preset: string                # Currently has no effect
      config_file: string           # Custom configuration file path
      cache: boolean                # Currently has no effect
      paths:                        # Tool-specific path overrides (scan, exclude)

    typoscript-lint:
      enabled: boolean              # Currently has no effect
      config_file: string           # Custom configuration file path
      indentation: integer          # Currently has no effect
      paths:                        # Tool-specific path overrides (scan, exclude)

    composer-normalize:
      enabled: boolean              # Currently has no effect
      paths:
        scan:                       # Directories searched for composer.json files
          - string
        exclude:                    # Currently has no effect
          - string

  # Output Configuration (currently has no effect)
  output:
    verbosity: string               # "quiet", "normal", "verbose", "very-verbose", "debug"
    colors: boolean
    progress: boolean

  # Performance Configuration (currently has no effect)
  performance:
    parallel: boolean
    max_processes: integer          # 1-16
    cache_enabled: boolean
```

The schema does not allow other keys. A file with an unknown key fails validation.

## Configuration Sections

### Project Section

| Option          | Type   | Default | Description                                                                                       |
|-----------------|--------|---------|---------------------------------------------------------------------------------------------------|
| `name`          | string | not set | Project name. Informational, shown by `config:validate`.                                         |
| `php_version`   | string | "8.3"   | Target PHP version of the shipped Rector configurations. Overridden by `tools.rector.php_version`. |
| `typo3_version` | string | "14.0"  | Informational, shown by `config:validate`. Currently has no effect on the tools; the rule set is selected by `tools.rector.level` and `tools.fractor.level`. Allowed: 12.x, 13.x, 14.x. |

**Example:**
```yaml
quality-tools:
  project:
    name: "my-typo3-extension"
    php_version: "8.3"
```

### Paths Section

The `paths` section defines which directories to scan and exclude during analysis. Entries are paths or glob patterns relative to the project root.

#### Basic Path Configuration

| Option    | Type  | Default                                                                                              | Description                                                  |
|-----------|-------|------------------------------------------------------------------------------------------------------|--------------------------------------------------------------|
| `scan`    | array | ["packages/", "config/system/"]                                                                      | Directories and patterns to analyze (supports glob patterns) |
| `exclude` | array | ["var/", "vendor/", "public/", "_assets/", "fileadmin/", "typo3/", "Tests/", "tests/", "typo3conf/"] | Directories and patterns to exclude (supports glob patterns) |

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
  replace them. The default exclude paths cannot be removed by configuration.

**Example:** analyse only two extensions instead of `packages/` and `config/system/`:

```yaml
quality-tools:
  paths:
    scan:
      - "packages/my_sitepackage/"
      - "packages/my_extension/"
```

Use `vendor/bin/qt config:show` to see the resulting scan paths.

#### Path Patterns

**Scan Paths Written by `qt config:init`:**

These are the values of the templates, not defaults:

- `--template=typo3-extension`: `["Classes/", "Configuration/", "Tests/"]`
- `--template=typo3-site-package`: `["packages/", "config/"]`
- `--template=typo3-distribution`: `["packages/", "config/system/", "config/sites/"]`

**Path Pattern Types:**

1. **Direct Paths**: Simple directory paths (e.g., `"src/"`, `"app/Classes/"`), scanned recursively
2. **Glob Patterns**: Wildcard patterns (e.g., `"packages/*/Classes"`, `"packages/*/composer.json"`); `**` is not recursive, see [How Scan Paths Are Resolved](#how-scan-paths-are-resolved)
3. **Vendor Packages**: Entries starting with `vendor/` (e.g., `"vendor/cpsit/*/Classes"`), or vendor
   namespace entries without the prefix (e.g., `"cpsit/*"`, `"cpsit/*/Classes"`). Both are resolved in
   the vendor directory of the project, also if composer.json sets another `vendor-dir`
   (e.g. `app/vendor`). A namespace entry applies if that namespace exists in the vendor directory;
   it then takes precedence over a project directory of the same name
4. **Exclusion Patterns**: Entries of `paths.exclude` (e.g., `"packages/legacy/"`, `"packages/*/Tests/"`)

#### How Exclude Paths Are Applied

- Exclude entries are relative to the project root; entries starting with
  `vendor/` are relative to the vendor directory, like the scan paths. `Tests/` excludes
  `<project root>/Tests` only, not `Tests/` folders inside packages. To exclude
  those, use a pattern such as `packages/*/Tests/`.
- Entries with `*`, `?`, `[` or `{` are expanded like glob entries in
  `paths.scan`: `*` and `?` do not cross `/`, so `packages/*/Tests` excludes
  `packages/a/Tests` (with everything below it), but not
  `packages/a/Classes/Tests`. Other entries are skipped if they do not exist.
- `paths.exclude` is combined with the default exclude paths, and
  `tools.<tool>.paths.exclude` is added for that tool.
- An entry, or a path matched by a glob entry, that contains a scan path is
  ignored for that run, so neither the default `vendor/` nor `vendor/*` removes
  an explicitly scanned `vendor/cpsit/*`.
- qt hands the exclusions to each tool: Rector, Fractor and PHP CS Fixer get them
  through the environment variable `QT_EXCLUDE_PATHS` (read by the shipped
  configurations), PHPStan through `excludePaths` in a temporary configuration,
  and for TypoScript Lint the scan paths are split around the excluded
  directories; if nothing is left, `lint:typoscript` ends with a notice and
  exit code 0. Composer Normalize does not search excluded directories for
  `composer.json` files.
- Custom Rector, Fractor or PHP CS Fixer configurations of a project only apply
  the exclusions if they read them, e.g. in a Rector configuration:

```php
use Cpsit\QualityTools\Tool\ExcludePaths;

return RectorConfig::configure()
    ->withSkip([...ExcludePaths::fromEnvironment()]);
```

See [ADR-0007](../../architecture/0007-apply-exclude-paths-per-tool.md) for the
reasoning.

#### Path Configuration Examples

Tool-specific paths are defined within each tool's configuration under
`tools.<tool>.paths`. `scan` replaces the global scan paths for that tool,
`exclude` is added to `paths.exclude` for that tool.

**Basic Example:**
```yaml
quality-tools:
  paths:
    scan:
      - "packages/"
      - "config/system/"
    exclude:
      - "packages/legacy/"
```

**Example with Glob Patterns:**
```yaml
quality-tools:
  paths:
    scan:
      - "packages/"                       # Standard packages directory
      - "config/system/"                  # System configuration
      - "src/"                            # Custom source directory, recursive
      - "vendor/cpsit/*/Classes"          # Classes/ of the CPSIT vendor packages
      - "custom-extensions/*/Classes/"    # Custom extension location
    exclude:
      - "packages/legacy/*"               # Exclude legacy packages
      - "vendor/cpsit/*/Tests"            # Exclude tests of the CPSIT packages
```

**Tool-Specific Paths:**
```yaml
quality-tools:
  paths:
    scan:
      - "packages/"
      - "config/system/"

  tools:
    rector:
      paths:
        scan:
          - "packages/"
          - "scripts/"                    # Include scripts for Rector only
        exclude:
          - "packages/legacy/*"           # Rector-specific exclusions

    fractor:
      paths:
        scan:
          - "config/sites/"

    phpstan:
      paths:
        exclude:
          - "packages/experimental/*"     # Exclude experimental code
```

#### Deprecated Options

The following options appear in earlier versions of this documentation, but have
never had any effect. They stay in the JSON schema, so existing configuration
files remain valid. `qt` prints a warning when one of them is set. They will be
removed in 15.0.

| Deprecated option               | Replacement               |
|---------------------------------|---------------------------|
| `paths.additional`              | `paths.scan`              |
| `paths.exclude_patterns`        | `paths.exclude`           |
| `paths.tool_overrides`          | `tools.<tool>.paths`      |
| `tools.<tool>.paths.additional` | `tools.<tool>.paths.scan` |

A tool-specific entry of `paths.tool_overrides.<tool>.exclude` becomes
`tools.<tool>.paths.exclude`. Note that `tools.<tool>.paths.scan` replaces the
global scan paths for that tool instead of adding to them.

### Tools Section

Each tool can be configured individually. `tools.<tool>.enabled` is accepted for every tool but currently has no effect: the `lint:` and `fix:` commands run the tool regardless of its value.

#### Tool Configuration Files

For each tool, qt uses the first of these configurations:

1. The `--config` option of the command
2. `tools.<tool>.config_file`
3. An auto-discovered file in the project root or `config/`: `rector.php`, `fractor.php`,
   `phpstan.neon`, `phpstan.neon.dist` (project root only), `.php-cs-fixer.dist.php`,
   `.php-cs-fixer.php`, `typoscript-lint.yml`, `typoscript-lint.yaml`
4. The configuration shipped with this package (for Rector and Fractor selected by `level`)

`config_file`:

- is read from the project-root and `config/` configuration files only, not from `~/.quality-tools.yaml`
- is relative to the project root
- is ignored if the file does not exist

A project's tool configuration file replaces only the shipped tool configuration. qt still passes the scan paths, the exclude paths and, for PHPStan, `level` and `memory_limit` to the tool. `level` of Rector and Fractor and `php_version` only affect the shipped configurations.

#### Rector Configuration

| Option        | Type    | Default             | Description                                                                                                                                       |
|---------------|---------|---------------------|---------------------------------------------------------------------------------------------------------------------------------------------------|
| `enabled`     | boolean | true                | Currently has no effect.                                                                                                                          |
| `level`       | string  | "typo3-14"          | Shipped rule set. `"typo3-13"` and `"typo3-14"` select `config/rector-typo3-{level}.php`. `"typo3-11"` and `"typo3-12"` are accepted, but use the same rules as `"typo3-14"`. |
| `config_file` | string  | not set             | Custom configuration file, see [Tool Configuration Files](#tool-configuration-files)                                                             |
| `php_version` | string  | project.php_version | PHP version for the shipped Rector configurations                                                                                                 |
| `dry_run`     | boolean | false               | Currently has no effect. Use `lint:rector` for a dry run.                                                                                         |
| `paths`       | object  | {}                  | Tool-specific path overrides                                                                                                                      |

**Example:**
```yaml
quality-tools:
  tools:
    rector:
      level: "typo3-13"
      php_version: "8.4"
      paths:
        scan:
          - "packages/"
          - "scripts/"                   # Include scripts for Rector
        exclude:
          - "packages/legacy/*"          # Exclude legacy code
```

#### Fractor Configuration

| Option        | Type    | Default    | Description                                                                          |
|---------------|---------|------------|--------------------------------------------------------------------------------------|
| `enabled`     | boolean | true       | Currently has no effect.                                                             |
| `level`       | string  | "typo3-14" | Rule set: `typo3-13` or `typo3-14`                                                   |
| `config_file` | string  | not set    | Custom configuration file, see [Tool Configuration Files](#tool-configuration-files) |
| `indentation` | integer | 2          | Currently has no effect. Allowed: 2-8.                                               |
| `paths`       | object  | {}         | Tool-specific path overrides                                                         |

**Example:**
```yaml
quality-tools:
  tools:
    fractor:
      level: "typo3-14"
      paths:
        scan:
          - "config/sites/*/setup.typoscript"  # Include site TypoScript
        exclude:
          - "packages/legacy/*"                # Exclude legacy packages
          - "packages/*/Configuration/TCA/Overrides/*"  # Exclude TCA overrides
```

`level` selects the shipped configuration `config/fractor-typo3-13.php` or
`config/fractor-typo3-14.php`. A project's own `fractor.php` or `--config` takes
precedence.

#### PHPStan Configuration

| Option         | Type    | Default    | Description                                                                          |
|----------------|---------|------------|--------------------------------------------------------------------------------------|
| `enabled`      | boolean | true       | Currently has no effect.                                                             |
| `level`        | integer | not set    | Analysis level (0-9, higher = stricter)                                              |
| `config_file`  | string  | not set    | Custom configuration file, see [Tool Configuration Files](#tool-configuration-files) |
| `memory_limit` | string  | not set    | Memory limit (e.g., "512M", "2G")                                                    |
| `paths`        | object  | {}         | Tool-specific path overrides                                                         |

`level` and `memory_limit` are passed to PHPStan as `--level` and `--memory-limit`,
also when the project has its own `phpstan.neon`. The command line options of
`qt lint:phpstan` take precedence. If `level` is not set, the level of the PHPStan
configuration applies (6 in the shipped `config/phpstan.neon`). If `memory_limit`
is not set, qt calculates a limit from the size of the scanned paths.

**Example:**
```yaml
quality-tools:
  tools:
    phpstan:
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

| Option        | Type    | Default | Description                                                                          |
|---------------|---------|---------|--------------------------------------------------------------------------------------|
| `enabled`     | boolean | true    | Currently has no effect.                                                             |
| `preset`      | string  | "typo3" | Currently has no effect. Allowed: typo3, psr12, symfony.                             |
| `config_file` | string  | not set | Custom configuration file, see [Tool Configuration Files](#tool-configuration-files) |
| `cache`       | boolean | true    | Currently has no effect.                                                             |
| `paths`       | object  | {}      | Tool-specific path overrides                                                         |

**Example:**
```yaml
quality-tools:
  tools:
    php-cs-fixer:
      paths:
        scan:
          - "packages/"
          - "scripts/"                       # Include scripts
        exclude:
          - "packages/experimental/*"        # Exclude experimental code
```

#### TypoScript Lint Configuration

| Option        | Type    | Default | Description                                                                          |
|---------------|---------|---------|--------------------------------------------------------------------------------------|
| `enabled`     | boolean | true    | Currently has no effect.                                                             |
| `config_file` | string  | not set | Custom configuration file, see [Tool Configuration Files](#tool-configuration-files) |
| `indentation` | integer | 2       | Currently has no effect. Allowed: 2-8.                                               |
| `paths`       | object  | {}      | Tool-specific path overrides                                                         |

**Example:**
```yaml
quality-tools:
  tools:
    typoscript-lint:
      paths:
        scan:
          - "config/sites/*/*.typoscript"     # Include all site configs
        exclude:
          - "packages/legacy/*"               # Exclude legacy packages
```

#### Composer Normalize Configuration

| Option    | Type    | Default | Description                                                                 |
|-----------|---------|---------|-----------------------------------------------------------------------------|
| `enabled` | boolean | true    | Currently has no effect.                                                    |
| `paths`   | object  | {}      | `paths.scan`: directories searched for `composer.json` files. `paths.exclude`: added to the global `paths.exclude`. |

`lint:composer` and `fix:composer` check these files:

- Without tool-specific paths: the `composer.json` in the project root, and
  every `composer.json` found recursively below the global scan paths. With the
  default scan paths this is the root file plus each package below `packages/`.
  A global `paths.scan` does not remove the root file: it belongs to every
  project, while the scan paths select the code to analyse.
- With `tools.composer-normalize.paths.scan`: every `composer.json` found
  recursively below the listed directories. The project root is not added; list
  `./` to include it (this then also searches the whole project).
- With `--path`: every `composer.json` found recursively below that path.

Directories named `vendor` or `node_modules`, hidden directories and the
exclude paths of `paths.exclude` and `tools.composer-normalize.paths.exclude`
are not searched. An unreadable directory is skipped with a warning. Each file
is checked once, even if several paths contain it.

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

The schema accepts these options, but they currently have no effect.

| Option      | Type    | Default  | Description                                                                         |
|-------------|---------|----------|-------------------------------------------------------------------------------------|
| `verbosity` | string  | "normal" | Currently has no effect. Allowed: quiet, normal, verbose, very-verbose, debug. Use `-v` / `-q`. |
| `colors`    | boolean | true     | Currently has no effect. Use `--ansi` / `--no-ansi`.                                |
| `progress`  | boolean | true     | Currently has no effect.                                                            |

### Performance Section

The schema accepts these options, but they currently have no effect.

| Option          | Type    | Default | Description                              |
|-----------------|---------|---------|------------------------------------------|
| `parallel`      | boolean | true    | Currently has no effect.                 |
| `max_processes` | integer | 4       | Currently has no effect. Allowed: 1-16. |
| `cache_enabled` | boolean | true    | Currently has no effect.                 |

## Environment Variables

Values in the configuration files can contain placeholders for environment variables:

```yaml
quality-tools:
  project:
    name: "${PROJECT_NAME:-my-project}"
    php_version: "${PHP_VERSION:-8.3}"

  tools:
    phpstan:
      level: ${PHPSTAN_LEVEL:-6}
      memory_limit: "${PHPSTAN_MEMORY:-1G}"
```

### Environment Variable Syntax

- `${VAR}` - replaced by the value of `VAR`; an empty string if `VAR` is not set
- `${VAR:-default}` - replaced by the value of `VAR`, or by `default` if `VAR` is not set
- `${VAR:default}` - same as `${VAR:-default}`

Only the variables listed in [Allowed Variables](environment-variables.md#allowed-variables) can be used.

### Types

The placeholders are replaced as text before the YAML is parsed. The type of the
value is the type YAML gives the resulting text:

- Leave placeholders for numbers and booleans unquoted, e.g. `level: ${PHPSTAN_LEVEL:-6}`.
- Use `true` / `false` for booleans; `yes` / `no` are strings and fail validation.
- An empty value (unset `${VAR}` without default) fails validation for most options.

## Validation

All configuration files are validated against the JSON schema `config/schema/quality-tools.json`. Common validation errors include:

- **Unknown keys**: only the keys listed above are allowed
- **Invalid option values**: enum values must match exactly
- **Type mismatches**: numbers must be numbers, booleans must be booleans
- **Range violations**: values must be within allowed ranges
- **Pattern violations**: strings must match required patterns (e.g. `memory_limit`, `php_version`)

Use `qt config:validate` to check your configuration. It runs only if a configuration
file exists in the project root, and it does not report invalid files in `config/` or
`~/.quality-tools.yaml` that were skipped; `qt config:show -v` lists those.

## Complete Examples

### Minimal Configuration
```yaml
quality-tools:
  paths:
    scan:
      - "packages/"
```

### TYPO3 Extension Configuration
```yaml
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
      - ".build/"

  tools:
    phpstan:
      level: 8
      memory_limit: "512M"
```

### Site Package Configuration
```yaml
quality-tools:
  project:
    name: "${PROJECT_NAME:-site-package}"
    php_version: "8.3"

  paths:
    scan:
      - "packages/"
      - "config/"

  tools:
    rector:
      level: "typo3-13"
    fractor:
      level: "typo3-13"
    phpstan:
      level: 6
      memory_limit: "${PHPSTAN_MEMORY:-1G}"
```

### Development Environment Configuration
```yaml
quality-tools:
  tools:
    phpstan:
      level: 5       # Lower level during development
```

### CI/CD Configuration
```yaml
quality-tools:
  project:
    name: "${PROJECT_NAME:-ci-project}"
    php_version: "${PHP_VERSION:-8.3}"

  tools:
    phpstan:
      level: ${PHPSTAN_LEVEL:-6}
      memory_limit: "${PHPSTAN_MEMORY:-2G}"
```
