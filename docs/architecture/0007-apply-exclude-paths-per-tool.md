# [ADR-0007] Apply Exclude Paths per Tool

## Status

Accepted

## Context

`paths.exclude` in `.quality-tools.yaml` (and `tools.<tool>.paths.exclude`) was merged into the
configuration and shown by `qt config:show`, but no runner used it (GL#44). The runners pass whole
directories such as `packages/` to the tools, so excluded subdirectories were analysed anyway.

The tools handle exclusions differently:

- Rector and Fractor: `withSkip()` in the PHP configuration, matching absolute paths and fnmatch patterns.
- PHPStan: `excludePaths` in the neon configuration; non-existent literal paths are an error.
- PHP CS Fixer: filters on the Symfony Finder of the configuration. When paths are given on the
  command line, these filters are only kept if the configured Finder has no `in()` directories.
- TypoScript Lint: `excludePatterns` in the YAML configuration, fnmatch against the file name only,
  so directories cannot be excluded with it.

None of the tools has a command line option for exclusions. The YAML and neon configurations cannot
read environment variables.

Exclude entries have always been interpreted relative to the project root (see
`PathExclusionFilter`), e.g. the default `Tests/` means `<project root>/Tests`.

## Decision

We will resolve exclude entries once in qt and hand them to each tool in the form the tool supports.

- Exclude entries stay relative to the project root. Literal entries are made absolute and only kept
  if they exist. Entries with glob characters (`*`, `?`, `[`, `{`) are expanded by qt with `glob()`,
  the same way as scan entries (ADR-0008): `*` does not cross `/`, and the project root is escaped
  before the entry is appended. Every tool receives the same list of existing absolute paths, and a
  path excludes everything below it. Excluding a directory at any depth needs a pattern such as
  `packages/*/Tests`. (Amended by GL#80; before, patterns were passed on as fnmatch patterns, and each
  tool matched them in its own way: PHP CS Fixer and PHPStan matched across `/`, Rector did not
  exclude the files below a matched directory, and TypoScript Lint expanded them with `glob()`.)
- Entries starting with `vendor/` are resolved in the detected vendor directory, also if
  composer.json sets another `vendor-dir`, the same way as scan entries.
- The global `paths.exclude` and the tool-level `tools.<tool>.paths.exclude` are combined.
- Rector, Fractor and PHP CS Fixer receive the list in the environment variable `QT_EXCLUDE_PATHS`
  (JSON). The shipped configurations read it through `Cpsit\QualityTools\Tool\ExcludePaths`.
  Custom project configurations can use the same class.
- PHPStan receives the list as `excludePaths` in the temporary configuration the runner already
  writes; the runner now also writes it for a single path when there are exclusions.
  PHPStan reads an entry with `*`, `?`, `[` or `]` as fnmatch pattern and replaces backslashes, so
  the runner writes these characters as bracket expressions (`[[]`, `[*]`, `[?]`) that match them
  literally.
- For TypoScript Lint, the runner splits the scan paths around the excluded directories: a
  directory that contains an excluded path is replaced by its children, minus the excluded ones.
  Files at such a level are passed only if they match the `filePatterns` of the configuration
  (the default patterns if the configuration cannot be parsed). If no path is left, the run ends
  with a notice and exit code 0, since typoscript-lint without path arguments would lint the paths
  of its configuration.
- Composer Normalize: the runner does not search excluded directories for `composer.json` files
  (GL#81). The `composer.json` in the project root is checked in addition to the files below the
  scan paths, also when the global `paths.scan` is set; only `--path` and
  `tools.composer-normalize.paths.scan` replace it. The root manifest belongs to every project,
  while the global scan paths select the code that the other tools analyse.
- An exclude entry, or a path matched by a glob entry, that contains a scan path (e.g. the default
  `vendor/` or `vendor/*` while `vendor/cpsit/*` is scanned) is dropped for that run, so explicitly
  scanned paths stay analysed.

## Consequences

### Positive Consequences
- `paths.exclude` works for all tools that qt runs with the shipped configurations.
- One place resolves the entries; each tool gets the form it understands.
- Follows the existing `QT_DYNAMIC_PATHS` mechanism of the Fractor runner.

### Negative Consequences
- Custom Rector, Fractor and PHP CS Fixer configurations of a project do not get the exclusions
  unless they read `ExcludePaths::fromEnvironment()`.
- The default `Tests/` exclusion still only covers `<project root>/Tests`, which may not be what
  users expect from the name.
- Glob entries are expanded when the command starts; a directory created during the run is not
  excluded. A long expansion is passed in full to every tool.

### Neutral Consequences
- The shipped `php-cs-fixer.php` no longer sets `in()` directories when run by qt, so the command
  line paths complete its Finder. When PHP CS Fixer is run directly, it keeps the default
  directories.

## Alternatives Considered

### Alternative 1: Match directory names at any depth
- Entries without an inner slash (`Tests/`, `var/`) would match a directory of that name anywhere.
- Not chosen: it changes the meaning of existing entries, and `var/` or `public/` would also match
  inside packages.

### Alternative 2: Split scan paths around excluded directories for all tools
- qt would replace `packages/` with its subdirectories minus the excluded ones for every tool.
- Not chosen as the general mechanism: deep or pattern exclusions lead to long path lists, and it
  changes what the tools report as analysed paths. Used only for TypoScript Lint, which has no
  directory exclusion.

### Alternative 3: Temporary TypoScript Lint configuration with `excludePatterns`
- Not chosen: TypoScript Lint matches these patterns against file names, not paths.

## References

- GL#44: paths.exclude is not applied to the paths passed to the tools
- GL#80: exclude globs crossed `/`, scanned paths were excluded by glob entries
- ADR-0008: scan path entry semantics
- GL#31: Story 6.2, additional scan paths and tool-specific path overrides
- `src/Utility/PathExclusionFilter.php`: existing root-relative interpretation of exclude entries
