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
default scan paths should become glob patterns, and what a user sees when a
glob entry matches nothing. The maintainer decided the first two in GL#52.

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

- The behaviour when all entries resolve to nothing is not unified yet. Rector,
  PHP CS Fixer and Fractor fall back to the project root, PHPStan falls back to
  the paths of its neon configuration, and Composer Normalize reports that no
  `composer.json` was found. The warnings make this visible but do not change
  it.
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
- Not chosen; a warning keeps the run going while showing the problem.

### Alternative 3: Change the working directory instead of escaping the root
- Running `glob()` with the project root as working directory avoids escaping,
  but changes global process state and would affect other code.
- Not chosen.

## References

- GL#52: Glob patterns in tool-level paths.scan resolve to no directory
- GL#45: paths.scan replaces the default scan paths
- GL#51: check of the user documentation against the actual behaviour
- `src/Utility/PathScanner.php`, `src/Tool/Runner/ScanPathWarnings.php`
