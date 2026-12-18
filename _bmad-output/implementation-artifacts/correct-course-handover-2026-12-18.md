# Handover for Correct Course (bmad-correct-course), 2026-12-18

## Goal

Finish GitLab milestone 2, "Epic 2: Platform Stability and Defect Resolution"
(global milestone id 48), and release a stable version (next: 14.0.2 or 14.1.0,
see "Release" below).

Correct Course should decide which open issues are needed for that release,
which move to a later milestone, and which planning artifacts must be updated
so that they match the code again.

## Scope rules (user decisions)

- Current phase: Epics 1, 2, 3 and 7, without issues labelled `nice-to-have`
  (https://frs.plan.io/issues/79374#note-8). Excluded: GL#13, GL#8, GL#21.
- Package-level configuration (`packages/*/quality-tools.yaml`) is not
  supported; a configuration for a single package may be decided later and is
  out of scope (ADR-0010).
- Per issue: commit, push and open an MR without asking; never merge. Pass
  `milestone_id: "48"` when filing issues (the iid "2" sets no milestone).

## What happened since the last BMad artifact

A series of bug fixes was done without BMad stories (GL#44 to GL#62, GL#79 to
GL#84, after release 14.0.1). Their code was then reviewed with
bmad-code-review over `c8a7293..main` (`c8a7293` = "[RELEASE] prepare version
14.0.1", untagged commit after the 14.0.1 tag) against architecture.md, prd.md
and the ADRs, in four groups:

| Group | Result |
|-------|--------|
| 1 src/config | Fixes GL#79 to GL#84, MRs !77 to !82, merged |
| 2 tests | Fixes GL#90, MR !83, merged; new bugs GL#86 to GL#89; GL#85 closed as duplicate of GL#70 |
| 3 ADRs 0007 to 0012 | Fixes GL#91, MR !84, merged |
| 4 composer constraints | No change needed (json-schema 5.x and 6.x both pass the suite) |

New ADRs from this work: 0007 (exclude paths per tool), 0008 (scan path entry
semantics), 0009 (process timeout for analysis runs only), 0010 (remove
package-level configuration source), 0011 (deprecate path options without
effect), 0012 (environment variables for shipped tool configurations).

Main is at f330f73. Tests: 1323, `composer lint` and `composer sca` clean.

## Open issues in milestone 2 (state 2026-12-18)

Bugs found by the documentation check (GL#60) and its follow-ups:

| GL | Title | Note |
|----|-------|------|
| 63 | `tools.<tool>.enabled: false` has no effect | |
| 64 | `output.*` and `performance.*` keys are read by nothing | implement or deprecate (like ADR-0011)? |
| 65 | Unread tool options accepted and written by config:init | |
| 66 | `project.typo3_version` is not used by any tool | |
| 67 | `--no-optimization` only hides the profile | |
| 68 | Memory limit can only be set for PHPStan | |
| 69 | Project root = nearest composer.json; TYPO3 check is dead code | open decision |
| 70 | Relative `--path` checked against cwd, tool runs in project root | includes the cases of GL#85 and two review findings (see comment) |
| 71 | `qt --version` prints 1.0.0-dev | relevant for a release |
| 72 | Env interpolation: silent default, test names in allowlist, comments | open decision |
| 73 | config:validate ignores config/ and global files; string for path lists | |
| 74 | Rector levels typo3-11 / typo3-12 accepted, run TYPO3 14 rules | |
| 75 | PHPStan level 10 cannot be set | |
| 76 | Paths of a project's own phpstan.neon / rector.php always replaced | open decision |
| 77 | `paths.scan` from global and project file merged, not replaced | open decision |
| 78 | Small configuration gaps (config_file in global file, QT_PROJECT_ROOT) | |

Bugs from the code review (group 2):

| GL | Title |
|----|-------|
| 86 | Namespace scan entries with a second glob resolve to nothing |
| 87 | TypoScript Lint ignores excludes inside symlinked scan paths |
| 88 | A tool process killed by a signal ends as "Unexpected Error" |
| 89 | Root composer.json is checked even if it is excluded |

Out of scope, but in the milestone: GL#13 (Story 2.4, security test suite,
`nice-to-have`). Correct Course should move it out of milestone 2 or mark
Story 2.4 as deferred, otherwise the milestone cannot be closed.

## Open decisions for the user

- GL#69: how the project root is detected (nearest composer.json vs. TYPO3
  check); the TYPO3 check is dead code.
- GL#72: environment variable interpolation rules.
- GL#76: whether qt may replace the paths of a project's own tool configs.
- GL#77: whether `paths.scan` from `~/.quality-tools.yaml` and the project file
  are merged or replaced.
- GL#64 / GL#65 / GL#66: implement the unread options or deprecate them
  (ADR-0011 is the pattern for deprecation).
- ADR-0008 tension: Alternative 5 was rejected because "the project root is
  never added", but with only the default scan paths and none of them present,
  Rector, PHP CS Fixer and Fractor fall back to the project root (stated in the
  negative consequences of the same ADR). Keep, or stop with a notice?

## Planning artifacts that no longer match the code

`_bmad-output/project-context.md`:
- Test rules require vfsStream / no real filesystem or processes in unit tests
  and `BaseTestCase` / `FilesystemTestCase` as base classes. The suite uses real
  temp directories (`glob()` does not work on vfsStream) and extends `TestCase`
  in about 100 files.
- "PHPStan level 6, 1G memory limit" (lines 22, 156) describes this
  repository's own `composer sca:php` and is correct. Line 263 ("PHPStan runs
  with `--memory-limit=1G`. Do not lower this; large TYPO3 projects ...") mixes
  this with qt's behaviour: since GL#83 qt passes level and memory limit only
  when configured, otherwise PHPStan's own default or the calculated estimate
  applies. Clarify which one is meant.
- Already updated in GL#84: `$_SERVER` exception for shipped tool configs
  (ADR-0012), ScanPathService / ToolConfigFileReader rule.

`_bmad-output/implementation-artifacts/sprint-status.yaml` is stale:
- Closed in GitLab but `backlog` in the file: 2.1 (GL#18), 2.3 (GL#19).
- Epic 1: 1.2 (GL#15) and 1.4 (GL#17) are reported done in earlier sessions;
  verify in GitLab before changing.
- The out-of-band fixes (GL#44 to GL#62, GL#79 to GL#91) have no story entries.
  Decide whether to record them (for example as one entry per review group) or
  only reference the milestone.

`architecture.md`, `prd.md`, `epics.md`: check against ADRs 0007 to 0012 (scan
and exclude semantics, timeouts, removed package-level config source,
deprecated path options, environment variables for tool configs). The code
review found no conflict with the architecture rules (thin commands, runner
DTOs, injected services), but the documents do not mention these decisions.

## Deferred work

`_bmad-output/implementation-artifacts/deferred-work.md` lists deferred
findings per review. For Correct Course relevant:
- Configuration is loaded several times per command (no cache in
  ConfigurationLoader); performance risk against NFR02.
- `ExcludePaths::split()`: very large trees can exceed ARG_MAX; symlink cycles.
- Namespace detection sends `acme/*` to `vendor/acme` even if the project has
  its own `acme/` directory; behaviour not decided.
- `../` and absolute scan / exclude entries are not checked against the project
  root (belongs to GL#13, out of scope).
- No CI job tests the lowest dependency versions; json-schema 5.x was checked
  by hand in the review.

## Other open items

- ai-kanban board: #549 (GL#60, documentation check) is in testing and can be
  closed (GL#60 is closed); #584 (only ComposerNormalizeCommand renders runner
  messages), #559 (config:validate reports an invalid ...), #553 (PHPUnit 12
  migration) are in the backlog without GitLab issues. Decide whether #584 and
  #559 need a GitLab issue in milestone 2.

## Release

- Last tag: 14.0.1. CHANGELOG has a long `[Unreleased]` section (Fixed and
  Changed entries for the work above).
- Behaviour changes users will notice (relevant for the version number):
  `paths.scan` replaces the defaults (GL#45), a configuration whose user scan
  paths all resolve to nothing now stops with an error (ADR-0008), deprecated
  path options produce warnings (ADR-0011), exclude globs no longer cross `/`
  (GL#80), PHPStan level and memory limit are no longer set by default (GL#83).
- GL#71 (`qt --version` prints 1.0.0-dev) should be fixed before a release.

## Suggested order after Correct Course

1. Resolve the open decisions, update the planning artifacts.
2. Sprint status sync (bmad-sprint-status / sprint-status.yaml).
3. Fix the issues kept in milestone 2, one MR per issue.
4. Release.
