# [ADR-0010] Remove the Package-Level Configuration Source

## Status

Accepted

## Context

The user documentation listed `packages/*/quality-tools.yaml` and `packages/*/.quality-tools.yaml`
as a configuration source between the global user configuration and the project configuration.
`ConfigurationHierarchy` only looked for these files when a package root different from the project
root was passed, and `ConfigurationLoader` never passed one. The files were never read (GL#62).

A test asserted a value from a package file and only passed because the value matched a default.

Implementing the source as documented would raise questions without a clear answer: a project run
covers several packages at once, so values from several package files would have to be combined
or applied per path, and every tool would need to run per package.

## Decision

We will remove the package-level configuration source instead of implementing it.

- `ConfigurationHierarchy` no longer has the precedence level `package_config` and the unused
  `$packageRoot` argument.
- The documentation lists only the sources that are read: package defaults, global user
  configuration, project configuration files and command line options.
- A configuration for a single package, used when qt runs inside that package, may be useful and
  can be decided separately. It is out of scope for now.

## Consequences

### Positive Consequences
- The documented precedence matches the code.
- One unused code path and its tests are removed.

### Negative Consequences
- Projects that relied on the documented behaviour have to move settings from package files into
  the project configuration, using `tools.<tool>.paths` for package-specific paths. Since the files
  were never read, the behaviour of these projects does not change.

### Neutral Consequences
- `config:show` no longer reports the source `package_config`.

## Alternatives Considered

### Alternative 1: Discover and merge package files
- Not chosen: merging settings of several packages into one run has no obvious semantics, and no
  project has asked for it.

### Alternative 2: Keep the code and remove only the documentation
- Not chosen: unreachable code would suggest a feature that does not exist.

## References

- GL#62: package-level `packages/*/quality-tools.yaml` is documented but never read
- GL#56: found while passing PHPStan options from `.quality-tools.yaml`
- `src/Configuration/ConfigurationHierarchy.php`
