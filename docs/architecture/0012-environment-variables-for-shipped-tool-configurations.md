# [ADR-0012] Environment Variables for Shipped Tool Configurations

## Status

Accepted

## Context

qt passes settings from `.quality-tools.yaml` to tools whose configuration is PHP code: the exclude
paths to Rector, Fractor and PHP CS Fixer (ADR-0007), and the PHP version to Rector (GL#47). These
tools have no command line option for the settings, and the shipped configuration files are loaded
by the tool process, not by qt.

The project rules say that business logic does not read environment variables directly; environment
access goes through `ProjectEnvironment` or `EnvironmentVariableInterpolationTrait`. Both are part of
the qt process and its service container, which do not exist inside a tool process.

## Decision

We will pass these settings in environment variables and read them with small static classes that
the shipped tool configurations call. These classes read `$_SERVER` directly.

- `Cpsit\QualityTools\Tool\ExcludePaths` reads `QT_EXCLUDE_PATHS` (JSON list of absolute paths).
- `Cpsit\QualityTools\Tool\PhpVersionTarget` reads `QT_PHP_VERSION`. The Rector runner sets it to
  `tools.rector.php_version` if configured, otherwise to `project.php_version`.
- The runners set the variables on the process environment; they derive the values from the loaded
  configuration.
- The exception to the rule on environment access is limited to code that runs inside a tool
  process. Code that runs in the qt process keeps using `ProjectEnvironment`.
- Without the variable (a tool run directly), the classes return a default: no exclude paths, or the
  default PHP version given by the configuration file.

## Consequences

### Positive Consequences
- The shipped configurations work with and without qt.
- Custom project configurations can read the same values through the same classes.

### Negative Consequences
- Two classes in `src/` read superglobals, and the values are not validated by the service
  container. Invalid values fall back to the defaults.

### Neutral Consequences
- The classes are static, because the tool configuration files have no access to qt's service
  container.

## Alternatives Considered

### Alternative 1: Generate a temporary tool configuration per run
- Used for PHPStan, whose neon configuration can include a base file. For PHP configurations, a
  generated wrapper would have to load the project or shipped configuration and change it after
  the fact, which Rector and Fractor do not support for all settings.

### Alternative 2: Build the service container inside the tool process
- Not chosen: loads qt's whole configuration stack into every tool run for two values.

## References

- ADR-0007: Apply Exclude Paths per Tool
- GL#47: pass `project.php_version` to Rector
- GL#84: document the exception
- `src/Tool/ExcludePaths.php`, `src/Tool/PhpVersionTarget.php`
