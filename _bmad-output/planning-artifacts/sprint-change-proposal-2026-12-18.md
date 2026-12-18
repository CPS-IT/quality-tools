# Sprint Change Proposal - 2026-12-18

**Project:** quality-tools
**Trigger:** Bug fixes outside BMad stories after 14.0.1 (GL#44 to GL#62, GL#79 to GL#91), the code review of `c8a7293..main`, and 20 open bugs in milestone 2
**Input:** `_bmad-output/implementation-artifacts/correct-course-handover-2026-12-18.md`
**Mode:** Batch
**Scope:** Moderate (backlog reorganization, planning artifacts updated, no replan)
**Status:** Approved by the user on 2026-12-18, with one addition: Story 1.3 (GL#16, TYPO3 version support matrix) must be done before release 14.1.0.

---

## Section 1: Issue Summary

After release 14.0.1 about 30 defects were fixed without BMad stories. The
documentation check (GL#60) found most of them; a code review of
`c8a7293..main` in four groups followed. The work produced ADR-0007 to
ADR-0012 and 20 new bug reports in milestone 2 ("Epic 2: Platform Stability
and Defect Resolution", global id 48).

As a result:

1. Milestone 2 cannot be closed: it holds 20 open bugs of very different
   weight, seven of which need a design decision, and GL#13 (Story 2.4,
   `nice-to-have`, out of scope for the current phase).
2. The planning artifacts no longer match the code or GitLab:
   `sprint-status.yaml` lists five closed stories as `backlog`;
   `project-context.md` prescribes test rules the suite does not follow;
   `architecture.md`, `prd.md` and `epics.md` do not mention ADR-0007 to
   ADR-0012 and contain statements that are no longer true (8-level hierarchy,
   loader caching, dependency versions, branch strategy).
3. A release is due: `[Unreleased]` in the CHANGELOG contains user-visible
   behaviour changes, and `qt --version` prints `1.0.0-dev` (GL#71).

**Issue type:** new understanding gained during implementation and review (no
strategic pivot, no failed approach).

**Evidence:** GitLab issue list of 2026-12-18; review findings in
`deferred-work.md`; code checks done for this proposal:

- `ConfigurationHierarchy::PRECEDENCE_LEVELS` has 7 levels (ADR-0010 removed `package_config`).
- `ConfigurationLoader` has no cache (deferred-work, group 1).
- No test extends `BaseTestCase` or `FilesystemTestCase`; vfsStream is used only inside these two unused base classes and `TestFilesystemService`.
- `composer.json`: Symfony `^7.4 || ^8.0`, `a9f/typo3-fractor ^1.1`, `ssch/typo3-rector ^3.15`, `phpstan/phpstan ^2.2`, PHP `^8.3`.

---

## Section 2: Impact Analysis

### Checklist results

| Item | Status | Note |
|------|--------|------|
| 1.1 Trigger | [x] | Out-of-band fixes GL#44-62, GL#79-91; documentation check GL#60 |
| 1.2 Problem statement | [x] | See Section 1 |
| 1.3 Evidence | [x] | See Section 1 |
| 2.1 Current epic (2) | [!] | Completable after the split below; GL#13 moved out |
| 2.2 Epic-level changes | [!] | Story 2.4 deferred; Story 2.6 (follow-up decisions) added |
| 2.3 Remaining epics | [!] | Epic 3 and 7 stories: test AC wording; Epic 6: Story 6.2 done; Epic 8: Story 8.2 overlaps GL#63 |
| 2.4 Obsolete / new epics | [x] | None obsolete; no new epic |
| 2.5 Order / priority | [x] | Unchanged: finish Epic 2, release, then Epics 1 (1.3), 3, 7 |
| 3.1 PRD | [!] | FR11, FR14, runtime matrix, current state |
| 3.2 Architecture | [!] | Stack, configuration rules, branch strategy, NFR02 claim, triage status, test stack |
| 3.3 UI/UX | [N/A] | CLI tool, no UX document |
| 3.4 Other artifacts | [!] | project-context.md, sprint-status.yaml, ADR-0008 wording, CHANGELOG, GitLab milestones |
| 4.1 Direct adjustment | Viable | Effort medium, risk low |
| 4.2 Rollback | Not viable | The merged fixes are reviewed and correct |
| 4.3 MVP review | Not viable | MVP unaffected |
| 4.4 Path | [x] | Direct adjustment with milestone split |

### Epic impact

- **Epic 1:** Stories 1.2 (GL#15) and 1.4 (GL#17) are closed in GitLab; Story 1.3 (GL#16, support matrix) is open. No scope change.
- **Epic 2:** Stories 2.1 (GL#18) and 2.3 (GL#19) are closed. Story 2.4 (GL#13) is deferred. The out-of-band fixes are recorded per group. A follow-up story (2.6) collects the issues that need a decision. The remaining clear fixes stay in milestone 2 and gate release 14.1.0.
- **Epic 3:** Stories 3.4 and 3.5 require unit tests with "a virtual filesystem abstraction"; the suite uses real temporary directories (`glob()` does not work on vfsStream). AC wording to be aligned.
- **Epic 6:** Story 6.2 (GL#31) is closed. Its AC names `paths.additional`, which is now deprecated (ADR-0011). Epic 6 is outside the current phase; only the status is corrected.
- **Epic 7:** Story 7.1 has the same vfsStream AC as 3.4/3.5. GL#4 (xlf linting) is in the Epic 7 milestone without a story; it stays there unchanged (not part of this proposal).
- **Epic 8:** Story 8.2 assumes `tools.<tool>.enabled`; GL#63 (milestone 2) makes the key work for the single-tool commands first. No change to Story 8.2 beyond a reference.
- **Epics 4, 5, 9:** no impact.

### Milestone 2 split (decided by the user)

**Stay in milestone 2, required for 14.1.0** (clear expected behaviour, no decision needed):

| GL | Title |
|----|-------|
| 63 | `tools.<tool>.enabled: false` has no effect |
| 67 | `--no-optimization` only hides the profile |
| 70 | Relative `--path` checked against cwd (includes GL#85 cases) |
| 71 | `qt --version` prints 1.0.0-dev |
| 73 | config:validate ignores config/ and global files; string for path lists (absorbs board #559) |
| 74 | Rector levels typo3-11 / typo3-12 accepted, run TYPO3 14 rules |
| 75 | PHPStan level 10 cannot be set |
| 78 | Small configuration gaps (config_file in global file, QT_PROJECT_ROOT) |
| 86 | Namespace scan entries with a second glob resolve to nothing |
| 88 | Tool process killed by a signal ends as "Unexpected Error" |
| 89 | Root composer.json is checked even if it is excluded |

GL#78 contains one decision ("whether `config_file` in the global file is
supported; otherwise warn"). Proposed default: not supported, warn. If the
user wants support instead, GL#78 moves to the follow-up milestone.

**Move to a new milestone "Epic 2 follow-up: Configuration Decisions"** (target 14.2.0):

| GL | Reason |
|----|--------|
| 64, 65, 66 | Implement or deprecate unread options (ADR-0011 pattern) |
| 69 | Project root detection rule |
| 72 | Environment variable interpolation rules |
| 76 | Paths of a project's own tool config |
| 77 | Merge or replace `paths.scan` across files |
| 68 | New option for three tools (closer to a feature) |
| 87 | Edge case (symlinked scan paths) |
| new | Configuration loaded several times per command, no cache (NFR02 risk, from deferred-work); to be filed |

The ADR-0008 tension (tool fallback to the project root when none of the
default scan paths exists) belongs to the same decision as GL#76 (which paths
apply when qt passes none). The behaviour stays for 14.1.0; the ADR wording is
corrected (Section 4, change G) and the decision is added to GL#76.

**Move out of milestone 2 without a new milestone:** GL#13 (Story 2.4,
`nice-to-have`). The deferred finding on `../` and absolute scan / exclude
entries stays attached to it.

### Artifact conflicts

- **PRD:** FR11 describes `paths.scan` as additive, it now replaces the defaults (GL#45); FR14 names 8 levels, there are 7 (ADR-0010); runtime matrix lists Symfony `^6.0 || ^7.0`, PHP `^8.2` for TYPO3 v13 and v13 as current target; "Current State" names v0.2.0.
- **Architecture:** technology stack outdated; "NFR02: ConfigurationLoader caching already in place" is wrong; triage section still "pending" (GL#18 closed); TYPO3 version config strategy describes proactive `release/typo3-NN` branches (superseded by ADR-0006); configuration and runner rules do not mention ADR-0007 to ADR-0012; test stack names vfsStream for unit tests.
- **project-context.md:** test rules (vfsStream, base classes); PHPStan memory rule mixes repository and qt behaviour; stack versions; branch strategy (`master`/`develop`, `feature/`, `issue/`); TYPO3 matrix.
- **sprint-status.yaml:** 1.2, 1.4, 2.1, 2.3, 6.2 done in GitLab; 2.4 deferred; out-of-band work missing.

### Technical impact

No code is changed by this proposal. The eleven fixes that stay in milestone 2
are each one MR. The CHANGELOG `[Unreleased]` section becomes `[14.1.0]`.

---

## Section 3: Recommended Approach

**Selected: Option 1 - Direct Adjustment, with a milestone split.**

- Keep the clear fixes in milestone 2 and release 14.1.0 after them.
- Move the decision issues to a follow-up milestone within Epic 2, so they stay in the current phase (Epics 1, 2, 3, 7) but no longer block the release.
- Bring the planning artifacts in line with the code and the ADRs.

**Rationale:** The merged fixes are reviewed; a rollback would only lose work.
The decision issues change user-visible behaviour (project root, env
interpolation, path precedence) and deserve their own ADRs; bundling them into
14.1.0 would delay a release that already fixes many defects. The clear fixes
are small and make the release consistent (correct version string, no silent
wrong rule set, no crash on a string path list).

**Version:** 14.1.0, not 14.0.2. ADR-0006 binds the major version to the TYPO3
major, so behaviour changes and new deprecations (ADR-0011) go into a minor
release.

**Effort:** medium (eleven small MRs, documentation edits). **Risk:** low.
**Timeline:** release after the eleven MRs; decision issues follow in 14.2.0.

**Alternatives considered:** resolving all 20 issues before the release
(rejected by the user: longer path to a release); releasing main now with only
GL#71 (rejected: ships known crashes and the silent wrong Rector rule set).

---

## Section 4: Detailed Change Proposals

### A. sprint-status.yaml

```
OLD:
  1-2-add-versioned-fractor-configurations-for-typo3-v13-and-v14: backlog  # GL#15
  1-4-establish-lts-elts-bugfix-branch-strategy: backlog  # GL#17
  ...
  2-1-triage-all-open-gitlab-issues: backlog  # GL#18
  2-3-resolve-di-configuration-inconsistency-issue-020: backlog  # GL#19
  2-4-comprehensive-security-test-suite-feature-033: backlog  # GL#13
  ...
  6-2-additional-scan-paths-and-tool-specific-path-overrides: backlog  # GL#31

NEW:
  1-2-add-versioned-fractor-configurations-for-typo3-v13-and-v14: done  # GL#15
  1-4-establish-lts-elts-bugfix-branch-strategy: done  # GL#17
  ...
  2-1-triage-all-open-gitlab-issues: done  # GL#18
  2-3-resolve-di-configuration-inconsistency-issue-020: done  # GL#19
  2-4-comprehensive-security-test-suite-feature-033: deferred  # GL#13, nice-to-have, no milestone
  ...
  # Out-of-band fixes after 14.0.1, without story files (milestone 2):
  2-x-documentation-check-fixes: done  # GL#44-62 (GL#60 documentation check)
  2-x-review-group-1-src-config-fixes: done  # GL#79-84, MRs !77-!82
  2-x-review-group-2-tests-fixes: done  # GL#90, MR !83
  2-x-review-group-3-adr-fixes: done  # GL#91, MR !84
  2-6-milestone-2-remaining-fixes: in-progress  # GL#63, 67, 70, 71, 73, 74, 75, 78, 86, 88, 89
  2-7-configuration-decisions-follow-up: backlog  # GL#64-66, 68, 69, 72, 76, 77, 87; milestone "Epic 2 follow-up"
  ...
  6-2-additional-scan-paths-and-tool-specific-path-overrides: done  # GL#31
```

Also: `last_updated: "2026-12-18"`; add `deferred` to the story status
definitions in the header comment.

Rationale: matches GitLab; records the out-of-band work per group (user decision).

### B. epics.md

**B1. Story 2.4 heading and note**

```
OLD:
### Story 2.4: Comprehensive security test suite (Feature 033)

NEW:
### Story 2.4: Comprehensive security test suite (Feature 033)

**Status:** Deferred (2026-12-18). Labelled `nice-to-have`, outside the current
phase; GL#13 removed from milestone 2. Also covers the unchecked `../` and
absolute scan / exclude entries noted in deferred-work.md.
```

**B2. New Story 2.6 and 2.7 after Story 2.5**

```
NEW:
### Story 2.6: Fix the remaining defects of milestone 2 before release 14.1.0

As a developer,
I want the defects found by the documentation check and the code review fixed,
So that 14.1.0 behaves as documented.

**Acceptance Criteria:**

- **Given** GL#63, 67, 70, 71, 73, 74, 75, 78, 86, 88 and 89
- **When** the story is complete
- **Then** each issue is fixed in its own MR with tests, following the "Expected" section of the issue
- **And** `qt --version` prints the installed version (GL#71)
- **And** `tools.<tool>.enabled: false` makes the single-tool commands skip the tool with a notice and exit 0 (GL#63)
- **And** user documentation and CHANGELOG are updated per issue
- **And** all five quality gates pass with zero errors

### Story 2.7: Decide and implement configuration behaviour (follow-up)

As a package maintainer,
I want the open configuration questions decided and recorded,
So that qt's configuration behaves predictably and the documentation can state it.

**Acceptance Criteria:**

- **Given** GL#64, 65, 66, 69, 72, 76, 77 (decisions), GL#68, 87 and the configuration caching issue
- **When** the story is complete
- **Then** each decision is recorded in an ADR or in the issue, and implemented or deprecated (ADR-0011 pattern)
- **And** GL#76 also decides the tool fallback when none of the default scan paths exists (ADR-0008)
- **And** all five quality gates pass with zero errors
```

**B3. Story 6.2 note**

```
NEW (below the Story 6.2 heading):
**Status:** Done (GL#31). Note: `paths.additional` named in the AC is
deprecated (ADR-0011); `paths.scan` replaces the default scan paths (GL#45).
```

**B4. Test wording in Stories 3.4, 3.5, 7.1**

```
OLD:
- **And** unit tests use a virtual filesystem abstraction for isolation; integration tests invoke the real binary
NEW:
- **And** unit tests do not run the tool binary (use temporary directories for filesystem access); integration tests invoke the real binary
```

Rationale: `glob()` and realpath-based path handling do not work on vfsStream;
the suite uses real temporary directories.

**B5. Story 8.2 reference**

```
NEW (below the AC of Story 8.2):
Note: `tools.<tool>.enabled` is implemented for the single-tool commands in
GL#63 (Story 2.6); this story reuses it for `qt lint` / `qt fix`.
```

**B6. FR11 and FR14 in the Requirements Inventory** -- same text as the PRD (change C).

### C. prd.md

**C1. FR11**

```
OLD:
- FR11: A developer can configure additional scan paths beyond the standard project structure in `.quality-tools.yaml`.
NEW:
- FR11: A developer can configure the scan paths in `.quality-tools.yaml`; configured paths replace the default scan paths (directories, glob entries and vendor namespace entries, ADR-0008) and can be narrowed with exclude paths (ADR-0007).
```

**C2. FR14**

```
OLD:
- FR14: The configuration system resolves an 8-level precedence hierarchy -- from highest to lowest: CLI arguments, project root config, config directory config, tool-specific project config, tool-specific config directory, package config, global user config (~/.quality-tools.yaml), package defaults -- ...
NEW:
- FR14: The configuration system resolves a 7-level precedence hierarchy -- from highest to lowest: CLI arguments, project root config, config directory config, tool-specific project config, tool-specific config directory, global user config (~/.quality-tools.yaml), package defaults -- ... (package-level configuration removed, ADR-0010)
```

**C3. Language and Runtime Matrix**

```
OLD:
| PHP | ^8.3 (current target); ^8.2 supported for TYPO3 v13 compatibility |
| Framework | Symfony Console / DI / Process / Filesystem ^6.0 or ^7.0 |
| TYPO3 target (current) | v13.4 (LTS) -- actively supported |
| TYPO3 target (new stable) | v14.3 -- released 2026-04-21; adoption overdue, high priority |
NEW:
| PHP | ^8.3 |
| Framework | Symfony Console / DI / Process / Filesystem / Yaml / Config ^7.4 or ^8.0 |
| TYPO3 target (current) | v14.3 -- default rule sets (quality-tools 14.x) |
| TYPO3 target (LTS) | v13.4 -- rule sets via `tools.rector.level` / `tools.fractor.level: typo3-13`; bug fixes on the `13.x` support branch (ADR-0006) |
```

**C4. Current State** (Project Scoping)

```
OLD:
`cpsit/quality-tools` v0.2.0 is the delivered MVP: ...
NEW:
`cpsit/quality-tools` 14.0.1 is the current release (MVP delivered at v0.2.0). Release 14.1.0 collects the defect fixes of Epic 2 (milestone 2); open configuration decisions follow in 14.2.0.
```

Add an `editHistory` entry dated 2026-12-18. No change to MVP scope or goals.

### D. architecture.md

**D1. Bundled tools and stack** (Established Technical Stack)

- Symfony `^7.4 || ^8.0`; PHPStan `^2.2`, level and memory limit only when configured (GL#56, GL#83; this repository's own `sca:php` uses level 6, 1G); Rector `ssch/typo3-rector ^3.15`, TYPO3 14 default, 13 via level; Fractor `a9f/typo3-fractor ^1.1`, TYPO3 14 default, 13 via level.
- Testing: "PHPUnit ^11.0; unit tests use real temporary directories where filesystem behaviour matters (glob, realpath); vfsStream is not used."

**D2. Configuration** (Architectural Decisions Already Made), append:

```
NEW:
- Scan paths: `paths.scan` replaces the default scan paths; entries are
  directories, glob entries or vendor namespace entries (ADR-0008); a
  configuration whose user scan paths all resolve to nothing stops with an error.
- Exclude paths: `paths.exclude` and `tools.<tool>.paths.exclude` are expanded
  by qt and passed per tool (ADR-0007).
- Configuration sources: no package-level configuration (ADR-0010).
- Path options without effect are deprecated with a warning (ADR-0011).
- Shipped tool configurations read qt's values from environment variables set
  by the runner (`QT_EXCLUDE_PATHS`, PHP version); `Tool\ExcludePaths` and
  `Tool\PhpVersionTarget` may read `$_SERVER` (ADR-0012).
```

**D3. Runner layer**, append:

```
NEW:
- Scan paths and their warnings come from the injected `ScanPathService`;
  PHPStan and TypoScript Lint configuration files are read through
  `ToolConfigFileReader`.
- Process timeout: lint runs 300 s, fix runs no timeout (ADR-0009).
```

**D4. Open GitLab Issues -- Prerequisite Triage**

```
OLD:
**Status:** GitLab MCP server configured but not yet available. Triage is pending.
NEW:
**Status:** Done (Story 2.1, GL#18). Defects found later are tracked in milestone 2 and its follow-up milestone.
```

**D5. TYPO3 Version Config Strategy**

```
OLD:
Dedicated bugfix branches (release/typo3-13, release/typo3-14) are created only for
LTS/ELTS maintenance (FR34), not for new-version development. ...
NEW:
Bugfix branches for an older TYPO3 major are cut on demand when a fix is needed
(e.g. `13.x`); the quality-tools major version follows the TYPO3 major (ADR-0006).
The level is selected with `tools.rector.level` / `tools.fractor.level`.
```

**D6. NFR coverage**

```
OLD:
- NFR02: ConfigurationLoader caching already in place
NEW:
- NFR02: not verified; the configuration is loaded several times per command
  and ConfigurationLoader has no cache (tracked in the Epic 2 follow-up milestone)
```

**D7. inputDocuments** in the front matter: add ADR-0006 to ADR-0012.

### E. project-context.md

**E1. Stack** -- Rector line: "ssch/typo3-rector ^3.15 -- TYPO3 14 by default, 13 via `tools.rector.level`"; Fractor line: "a9f/typo3-fractor ^1.1 -- TYPO3 14 by default, 13 via `tools.fractor.level`"; Symfony `^7.4 || ^8.0`; PHPStan line: "PHPStan ^2.2". Remove the vfsStream line. Update the TYPO3 matrix: v14 active (default), v13 LTS via level and `13.x` branch.

**E2. Test Organization**

```
OLD:
- Unit tests: isolated, no real filesystem or processes. Use vfsStream for
  filesystem operations and `BufferingOutputCollector` in place of `OutputInterface`.
...
- Test class base types: extend `BaseTestCase` for standard units, `FilesystemTestCase`
  for tests needing vfsStream setup. Do not extend PHPUnit's `TestCase` directly.
NEW:
- Unit tests: no real tool processes. Filesystem access uses real temporary
  directories (glob() and realpath() do not work on vfsStream); clean them up in
  tearDown. Use `BufferingOutputCollector` in place of `OutputInterface`.
...
- Test classes extend PHPUnit's `TestCase`. `BaseTestCase` / `FilesystemTestCase`
  are unused.
```

Remove `- vfsStream does not support all filesystem operations ...` under
Common Mistakes, or reword it as the reason for the rule above.

**E3. PHPStan memory rule** (Common Mistakes)

```
OLD:
- PHPStan runs with `--memory-limit=1G`. Do not lower this; large TYPO3 projects
  exhaust memory at the default limit (the original reason for this package).
NEW:
- This repository's `composer sca:php` runs PHPStan at level 6 with
  `--memory-limit=1G`; do not lower it. qt itself passes a level and memory
  limit to PHPStan only when configured (`--level`, `--memory-limit`,
  `tools.phpstan.*`); otherwise the level of the PHPStan config and the
  calculated memory estimate apply (GL#56, GL#83).
```

**E4. Branch Strategy**

```
OLD:
- Main branch: `master`. Development branch: `develop`.
- Feature branches: `feature/NNN-short-description`.
- Issue/bugfix branches: `issue/NNN-short-description`.
- Release branches: `release/X.Y.Z`.
NEW:
- Trunk-based on `main` (ADR-0006); support branches per older TYPO3 major on demand (`13.x`).
- Work branches: `<type>/<GL-number>-short-description` (e.g. `task/91-adr-corrections`, `bugfix/...`).
- One MR per GitLab issue.
```

Update `Last updated`.

### F. GitLab

- Create milestone "Epic 2 follow-up: Configuration Decisions" (target 14.2.0).
- Move GL#64, 65, 66, 68, 69, 72, 76, 77, 87 to it.
- File one issue in it: "Configuration is loaded several times per command (no cache in ConfigurationLoader)", from deferred-work.
- Remove GL#13 from milestone 2; comment with the reason (`nice-to-have`, deferred).
- Comment on GL#73 that it also covers board #559 (doubled file prefix, "Unexpected Error" for a validation failure).
- Comment on GL#76 that it also decides the ADR-0008 tool fallback.

### G. ADR-0008 wording

```
OLD (Alternative 5):
- Least disruptive, but the tools would still analyse something other than
  what was configured, contrary to the rule that the project root is never
  added.
NEW:
- Least disruptive, but the tools would still analyse something other than
  what the user configured, contrary to the rule that neither entry form adds
  the project root. (With only the default scan paths and none present, the
  tool fallbacks remain; see Negative Consequences and GL#76.)
```

Rationale: removes the contradiction with the Negative Consequences of the same
ADR without changing the decision.

### H. ai-kanban board

- #549 (GL#60) -> done (GL#60 closed).
- #559 -> link to GL#73; close when GL#73 is merged.
- #584 -> stays on the board (internal consistency, no user-visible defect); no GitLab issue.
- #553 (PHPUnit 12) -> unchanged.

---

## Section 5: Implementation Handoff

**Scope:** Moderate -- backlog reorganization plus planning artifact updates;
implementation by the Developer agent.

| Role | Responsibility |
|------|----------------|
| Developer agent (this session, after approval) | Apply changes A, B, C, D, E, G to the files; one MR "[DOC] align planning artifacts after Correct Course" |
| Developer agent / user | GitLab changes F (milestone, moves, new issue, comments); board updates H |
| Developer agent | Story 2.6: one MR per issue (GL#63, 67, 70, 71, 73, 74, 75, 78, 86, 88, 89) |
| User | Review and merge MRs; decide GL#78 detail (global `config_file`: warn, proposed) |
| User + Developer agent | Release 14.1.0 after Story 2.6: CHANGELOG `[Unreleased]` -> `[14.1.0]`, tag, close milestone 2 |
| Later (Story 2.7) | Decisions for GL#64-66, 69, 72, 76, 77 with ADRs |

**Required before the release (user addition):** Story 1.3 (GL#16, TYPO3
version support matrix). GL#16 stays in the Epic 1 milestone; it is a release
gate like milestone 2.

**Success criteria:**

- sprint-status.yaml matches GitLab for all stories of Epics 1, 2 and 6.
- Milestone 2 contains only GL#63, 67, 70, 71, 73, 74, 75, 78, 86, 88, 89; all closed before the release.
- project-context.md, architecture.md, prd.md and epics.md no longer contradict ADR-0006 to ADR-0012 or the test suite.
- GL#16 is closed and the support matrix is linked from the user guide.
- `qt --version` of the release prints 14.1.0.
- All five quality gates and the test suite pass on the release commit.

---

## Execution Log (2026-12-18)

- A, B, C, D, E, G applied on branch `task/correct-course-2026-12-18`.
- F: milestone "Epic 2 follow-up: Configuration Decisions" created (iid 10, global id 70); GL#64, 65, 66, 68, 69, 72, 76, 77, 87 moved to it; GL#92 filed in it (configuration caching); GL#13 removed from milestone 2; comments on GL#13, 16, 73, 76; milestone 2 description updated with Stories 2.4 to 2.6 and the 14.1.0 gate (milestone 2 plus GL#16).
- H: board #549 done; #559 linked to GL#73; #584 kept on the board.
- Note for Story 1.3: its AC lists v10 to v14 with config file names, but only `typo3-13` and `typo3-14` exist (see the comment on GL#16).
