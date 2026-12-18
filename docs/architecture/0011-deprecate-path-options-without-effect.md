# [ADR-0011] Deprecate Path Options Without Effect

## Status

Accepted

## Context

The documentation (README, configuration reference, YAML guide and CLAUDE.md) described the options
`paths.additional`, `paths.exclude_patterns`, `paths.tool_overrides` and
`tools.<tool>.paths.additional`. The JSON schema accepted them and `PathResolutionService` had
getters for them, but no runner called these getters. Setting them changed nothing (GL#51).

Their intended behaviour is covered by options that work: `paths.scan`, `paths.exclude` and
`tools.<tool>.paths.scan` / `tools.<tool>.paths.exclude` (ADR-0007, ADR-0008).

Existing configuration files may contain the options, and `config:validate` validates against the
schema.

## Decision

We will deprecate the options and remove them in the next major version (15.0) instead of
implementing them.

- The schema keeps accepting them, so existing configuration files stay valid.
- `DeprecatedPathOptions` finds them in the merged configuration. Tool commands show a warning for
  each option that is set, naming the replacement; `config:validate` reports them as well.
- The unused getters in `PathResolutionService` are removed. The documentation lists the options
  only in a "Deprecated Options" table with their replacements.

## Consequences

### Positive Consequences
- Users who set one of the options learn that it has no effect and what to use instead.
- There is one way to configure scan and exclude paths.

### Negative Consequences
- The schema carries four options without effect until 15.0.

### Neutral Consequences
- Behaviour of tool runs does not change, since the options never had an effect.

## Alternatives Considered

### Alternative 1: Implement the options
- Not chosen: they duplicate `paths.scan`, `paths.exclude` and `tools.<tool>.paths`, and their
  combination rules were never specified.

### Alternative 2: Remove the options from the schema now
- Not chosen: configuration files that contain them would fail validation within a minor version.

## References

- GL#51: docs describe path options that have no effect
- GL#58: deprecation warnings for the options
- ADR-0007, ADR-0008
- `src/Configuration/DeprecatedPathOptions.php`
