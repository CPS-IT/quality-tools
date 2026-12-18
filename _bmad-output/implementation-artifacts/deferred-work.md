# Deferred Work

## Deferred from: code review of 1-1-add-versioned-rector-configurations-for-typo3-v13-and-v14 (2026-05-06)
Items surfaced during reviews that are real but not actionable in their originating
story. Each entry notes where it came from.

## Deferred from: code review of story 2-2-fix-pathresolutionservice-nested-structure-bug-issue-025 (2026-06-06)

- `$installPath` undefined when count($installedProjects) > 1: error_log continues silently into undefined variable use. Pre-existing pattern copied from original rector.php. [config/rector-typo3-13.php:23, config/rector-typo3-14.php:23]
- `getInstallPath()` can return null, string concatenation produces broken paths silently. Pre-existing pattern. [config/rector-typo3-13.php:28, config/rector-typo3-14.php:29]
- `configLoader->load()` called twice per `resolveConfigPath` invocation if loader is not cached. Needs loader caching investigation. [src/Tool/Runner/RectorRunner.php:124]
- Fallback `rector.php` path returned without existence check. Pre-existing pattern. [src/Tool/Runner/RectorRunner.php:131]
- No test covers the branch where `resolveToolConfigPath` returns a non-null discovered path, bypassing level logic. Pre-existing test gap. [tests/Unit/Tool/Runner/RectorRunnerTest.php]
- `setUp` mock in `RectorRunnerTest` does not stub `getResolvedPathsForTool`, relying on PHPUnit null return for arrays. Pre-existing test setup pattern. [tests/Unit/Tool/Runner/RectorRunnerTest.php:44]
- tools.<tool>.paths with an `additional`/`exclude` sub-key but no `scan` key now returns `[]` from `getToolPaths()`, so those configured paths are silently ignored. The schema permits this shape (`scan` is optional). No test covers "paths present, scan absent" -- the case where the new `['scan'] ?? []` diverges most from the old code. Explicitly scoped to Story 6.2 per the story's Dev Notes. [src/Service/PathResolutionService.php:78]
- A non-list `scan` value (e.g. a string) reaching `getToolPaths()` via the deferred-validation `Configuration` path would trigger string-offset access. Pre-existing concern of the unvalidated config path; the validated load path rejects a string `scan` at schema validation. [src/Service/PathResolutionService.php:78]
- An explicit `scan: []` override silently falls back to the global PathScanner rather than scanning nothing. This is the pre-existing `!empty($toolPaths)` semantics of `getResolvedPathsForTool()`, unchanged by this fix; flagged for a future design decision on whether explicit-empty should mean "no override" or "scan nothing". [src/Service/PathResolutionService.php:59]
- No unit test exercises an unknown/absent tool name or a second tool name; only `rector`/`phpstan` are tested, so an implementation that ignored the `$tool` argument would still pass. Minor coverage gap beyond AC3's required valid/empty/missing-key cases. [tests/Unit/Service/PathResolutionServiceTest.php:416]

## Deferred from: code review of 2-5-fix-typoscript-lint-yaml-config-overwrite-validation-error (2026-05-19)

- config/typoscript-lint.yaml (tool_config_dir level) has no end-to-end test -- no integration test places the file at config/ and verifies discovery and routing through loadConfigurationFile
- ConfigurationDiscovery::loadConfigurationFile guard has no dedicated unit test -- the secondary fix (routing tool-specific YAML away from schema validation) is covered only through integration tests
- TypoScriptLintRunner::DEFAULT_CONFIG_FILE hardcodes .yml -- pre-existing inconsistency with the new .yaml support; the fallback default path still uses the old extension

## Deferred from: code review of c8a7293..main, group 1 src/config (2026-12-17)

- The configuration is loaded several times per command (ScanPathWarnings, resolveExcludePaths, resolvePhpVersion, getToolConfig, resolveTargetPaths, findComposerJsonFiles each call `configLoader->load()`); ConfigurationLoader has no cache. Performance risk against NFR02, no functional defect. [src/Tool/Runner/*Runner.php]
- `ExcludePaths::split()` passes every file of a split level as its own argument and follows directory symlinks with `is_dir()`: very large trees can exceed ARG_MAX, a symlink cycle recurses without end. Edge case, not seen in practice. [src/Tool/ExcludePaths.php]
- Exclude entries are compared via realpath against target paths; with a relative or non-real `--path` the "scanned path wins" check does not match. Belongs to the relative `--path` issue GL#70. [src/Service/PathResolutionService.php:137]

## Deferred from: code review of c8a7293..main, group 2 tests (2026-12-18)

- `testClearVendorPathCache` / `testClearAllCaches` only check that the methods run, not that a cache is cleared. Moved pre-existing tests; `createComposerProject` would allow a real check (change `vendor-dir`, clear, resolve again). [tests/Unit/Service/PathResolutionServiceTest.php]
- Tests clear `QT_PROJECT_ROOT` with `putenv('QT_PROJECT_ROOT')` in tearDown instead of restoring a previous value. Pattern across the suite, not specific to this range. [tests/Unit/Tool/Runner/*Test.php, tests/Unit/Service/ToolConfigFileReaderTest.php]
- Namespace detection in `PathScanner` sends an entry such as `acme/*` to `vendor/acme` when that vendor namespace exists, even if the project has its own `acme/` directory; no warning. Behaviour is not decided or documented. [src/Utility/PathScanner.php:149]
- Scan and exclude entries with `../` or absolute paths are not checked against the project root (no SecurityService call on these entries); no test pins either behaviour. Belongs to the security test suite GL#13, which is out of scope for the current phase. [src/Service/PathResolutionService.php, src/Utility/PathScanner.php]
- Spec outdated (for Correct Course): project-context.md requires vfsStream / no real filesystem or processes in unit tests and `BaseTestCase`/`FilesystemTestCase` as base classes; the suite uses real temp directories (glob() does not work on vfsStream) and extends `TestCase` in 101 files. [_bmad-output/project-context.md]
