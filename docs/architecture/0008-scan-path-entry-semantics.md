# [ADR-0008] Scan Path Entry Semantics: Directories, Globs and Unmatched Patterns

## Status

Accepted

## Context

Entries in `paths.scan` and `tools.<tool>.paths.scan` can be plain directory
paths (`packages/`) or glob patterns (`packages/*/`, `packages/*/composer.json`).
Both forms are resolved by `PathScanner` relative to the project root.

GL#52 reported that glob entries in tool-level scan paths resolved to nothing
while the literal entry `packages/a` worked. One cause was found and fixed:
`PathScanner` built the glob pattern by prepending the project root unescaped,
so glob characters in the root path (`[`, `]`, `{`, `}`, `?`, `*`) became part
of the pattern. A root such as `/home/user/project [1]` matched nothing. A
glob entry that matches nothing was dropped without any notice, so the
problem was hard to see.

Open questions were how the two entry forms relate to each other, whether the
default scan paths should become glob patterns, what a user sees when a glob
entry matches nothing, and what happens when no entry resolves at all. Before
this decision, Rector, PHP CS Fixer and Fractor then fell back to the project
root, PHPStan to the paths of its neon configuration, and Composer Normalize
reported that no `composer.json` was found. The maintainer decided these
questions in GL#52.

## Decision

- The default scan paths stay directories: `packages/` and `config/system/`.
- A directory entry means everything below it, recursively, for all tools.
- A glob entry selects the matching directories or files. Each match is then
  handled like a directory or file entry.
- Neither form adds the project root.
- Only the configured pattern is expanded. The project root and the vendor path
  are literal: glob characters in them are escaped before `glob()` is called.
- A glob entry that matches nothing is dropped, and every tool command prints a
  warning that names the pattern before the tool runs. A missing directory
  entry is still dropped without a warning.
- If none of the scan paths configured by the user resolves to an existing path,
  the command stops with a configuration error naming the entries, before the
  tool is called. "Configured by the user" means `tools.<tool>.paths.scan`, or
  a `paths.scan` that differs from the defaults. If only the default scan paths
  are in effect and none exists, the previous behaviour is kept, so a project
  without `packages/` still works without configuration.
- `**` is not given a special meaning. PHP `glob()` treats it like `*`; this is
  documented, and recursive support is left to the documentation check (GL#51).

## Consequences

### Positive Consequences

- Glob entries work regardless of the characters in the project path.
- A mistyped or outdated glob entry is visible in the command output instead of
  silently narrowing the analysed code.
- Default configuration keeps the simplest form, which users copy when they
  replace `paths.scan` (GL#45).

### Negative Consequences

- A configuration whose scan paths all point to missing directories, which
  used to analyse the project root or the tool's own paths, now fails. This is
  intended, but it can surface in existing CI setups.
- With only the default scan paths and none of them present, the tool-specific
  fallbacks remain (project root for Rector, PHP CS Fixer and Fractor; neon
  paths for PHPStan).
- Missing directory entries remain silent, which can hide a typo in a directory
  name.

### Neutral Consequences

- Runner descriptions (`ToolRunDescription`) carry a list of warnings that the
  info display renders for every tool command.
- On systems where the directory separator is not `/`, `glob()` does not accept
  a backslash as escape character; the root is not escaped there.

## Alternatives Considered

### Alternative 1: Glob patterns as default scan paths
- Defaults such as `packages/*/` would yield zero paths for a project without
  `packages/`, drop files placed directly in `packages/`, and have no meaningful
  form for `config/system/`.
- Rejected by the maintainer in GL#52.

### Alternative 2: Fail the command when a glob entry matches nothing
- Strict, but a single stale entry in a shared configuration would block every
  run, including CI pipelines.
- Not chosen; a warning keeps the run going while showing the problem. The run
  stops only when no configured entry resolves at all (see Decision).

### Alternative 3: Change the working directory instead of escaping the root
- Running `glob()` with the project root as working directory avoids escaping,
  but changes global process state and would affect other code.
- Not chosen.

### Alternative 4: Stop whenever no scan path resolves, including the defaults
- Consistent, but a project without `packages/` that relies on the defaults
  would fail without any configuration change.
- Not chosen; the stop applies to paths configured by the user only.

### Alternative 5: Keep the tool fallbacks and print a summary warning
- Least disruptive, but the tools would still analyse something other than
  what the user configured, contrary to the rule that neither entry form adds
  the project root. (With only the default scan paths and none present, the
  tool fallbacks remain; see Negative Consequences and GL#76.)
- Not chosen.

## References

- GL#52: Glob patterns in tool-level paths.scan resolve to no directory
- GL#45: paths.scan replaces the default scan paths
- GL#51: check of the user documentation against the actual behaviour
- `src/Utility/PathScanner.php`, `src/Service/ScanPathService.php` (warnings and
  the stop for unresolved user scan paths; before GL#84 `ScanPathWarnings` and
  `ScanPathGuard` in `src/Tool/Runner/`)
