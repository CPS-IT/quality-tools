# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html)
with TYPO3-aligned major versions.

## Version Numbering Strategy

Starting with version 13.0, the major version number aligns with the targeted TYPO3 major version:
- quality-tools 13.x targets TYPO3 v13
- quality-tools 14.x targets TYPO3 v14

See [ADR-0006](docs/architecture/0006-typo3-aligned-trunk-based-versioning.md) for details.

## [Unreleased]

### Fixed
- Tool processes no longer abort after 60 seconds: `ProcessExecutor` ran every tool with Symfony Process' default timeout, which killed Rector or PHPStan runs on larger projects. Lint commands now have a limit of 5 minutes; fix commands have no timeout, so a tool is not stopped while it writes files. A timeout ends with a process error naming the tool instead of an unexpected error (GL#82, ADR-0009)
- Tool-level `paths.scan` entries are now resolved against the project root like the global scan paths; PHPStan looked for them relative to its temporary config in the system temp directory and failed (GL#46)
- `lint:phpstan` now passes a single configured path to PHPStan; before, it was only applied when two or more paths were configured (GL#46)
- The default `config/phpstan.neon` no longer uses paths relative to the vendor directory, which only resolved when vendor was two levels below the project root; the paths are now relative to the directory qt is run from (GL#50)
- With several scan paths, `lint:phpstan` now replaces the paths of the base config instead of adding them, and a relative `--config` path is included by its absolute path (GL#50)
- `paths.scan` in `.quality-tools.yaml` now replaces the default scan paths (`packages/`, `config/system/`) instead of being added to them, so a project can narrow the scan scope (GL#45)
- `lint:composer` and `fix:composer` now check the project root `composer.json` and every `composer.json` found recursively below the scan paths (skipping `vendor`, `node_modules` and hidden directories); before, only a `composer.json` directly inside each scan path was checked, so the default paths found no file and the command failed (GL#49)
- `project.php_version` (or `tools.rector.php_version`) is now passed to Rector; the shipped Rector configurations were fixed to PHP 8.3 and the ExtEmConf constraint `8.2.0-8.3.99` (GL#47)
- Glob entries in `paths.scan` and `tools.<tool>.paths.scan` (e.g. `packages/*/`) now resolve when the project root path contains glob characters such as `[`, `]`, `{` or `}`; before, the root was expanded as part of the pattern and every glob entry resolved to nothing. A glob entry that matches nothing is ignored with a warning naming the pattern; if none of the configured scan paths exists, the command stops with an error instead of analysing the project root or the tool's own paths (GL#52)
- `paths.exclude` and `tools.<tool>.paths.exclude` are now applied: Rector, Fractor and PHP CS Fixer receive them in `QT_EXCLUDE_PATHS`, PHPStan as `excludePaths`, and TypoScript Lint scan paths are split around excluded directories; entries are relative to the project root (GL#44, ADR-0007)
- Installing qt no longer downgrades `a9f/typo3-fractor` or `justinrainbow/json-schema` in a project: the requirements are widened to `^1.1` (was `~1.0.0` in 14.0.1) and `^5.2 || ^6.0` (was `^5.2`). Renovate now widens `require` ranges instead of replacing them (GL#55)
- `tools.phpstan.level` and `tools.phpstan.memory_limit` from `.quality-tools.yaml` are now passed to PHPStan; `--level` and `--memory-limit` on the command line take precedence. Without either, the level of the PHPStan config and the calculated memory limit apply as before; the package no longer adds a default level 6 and memory limit 1G to the merged configuration. Note: a `.quality-tools.yaml` created by `qt config:init` sets both keys, which now override the level of a project's own `phpstan.neon` (GL#56)
- The verbose output (`-v`) shows the memory limit that is passed to the tool instead of always showing the calculated estimate (GL#56)
- If qt passes no paths to PHPStan, the memory estimate now counts the files in `parameters.paths` of the PHPStan configuration (read with `phpstan dump-parameters`); before, it counted no files and used the limit for an empty project (GL#57)
- Vendor namespace entries in `paths.scan` (e.g. `cpsit/*`, `cpsit/*/Classes`) now resolve in the vendor directory; before, they were treated as paths relative to the project root and matched nothing. Scan and exclude entries starting with `vendor/` now follow a custom composer `vendor-dir` such as `app/vendor` (GL#59)
- `PathResolutionService` keeps its path scanner and vendor directory per project root; before, it reused those of the first project root for every later root. A single `qt` run was not affected (GL#61)
- `lint:phpstan` no longer leaves an empty `phpstan_*` file in the system temp directory on each run with several paths or exclude paths, writes the paths of its temporary config as quoted NEON strings (a path with ` #`, `'` or `%` broke the config), and runs `phpstan dump-parameters` at most once per command (GL#79)
- Glob entries in `paths.exclude` and `tools.<tool>.paths.exclude` are now expanded by qt like glob entries in `paths.scan`: `*` no longer crosses `/` (with `packages/*/Tests`, PHP CS Fixer and PHPStan also excluded `packages/a/Classes/Tests`), Rector now excludes the files below a directory matched by a glob entry, and all tools receive the same paths. A path matched by a glob entry that contains a scan path is no longer excluded (`vendor/*` kept excluding a scanned `vendor/cpsit/*/Classes`), and a project root with `[`, `*` or `?` no longer disables exclude paths in PHP CS Fixer and PHPStan. A brace entry such as `packages/{a,b}` in `paths.scan` that matches nothing now gives the unmatched-pattern warning. Default scan paths written as `./packages` or in another order no longer count as configured paths (GL#80, ADR-0007)
- `lint:composer` and `fix:composer` no longer search excluded directories (`paths.exclude`, `tools.composer-normalize.paths.exclude`) for `composer.json` files, and skip an unreadable directory with a warning instead of aborting. `lint:typoscript` ends with a notice and exit code 0 if the exclude paths leave nothing to lint; before, typoscript-lint linted the paths of its configuration, including the excluded directories. A TypoScript Lint configuration that cannot be parsed no longer aborts qt with an unexpected error; typoscript-lint reports it (GL#81)
- The JSON schema no longer declares the defaults `6` for `tools.phpstan.level` and `1G` for `tools.phpstan.memory_limit`, which qt has not applied since GL#56; the descriptions state what applies when they are not set. The unused constants `ConfigurationInterface::DEFAULT_PHPSTAN_LEVEL` and `DEFAULT_PHPSTAN_MEMORY_LIMIT` are removed (GL#83)
- A process timeout no longer shows the hint to check whether the tool binary is installed (GL#84)
- `qt --version` now prints the installed version of the package as recorded by Composer (e.g. `14.1.0`, or `dev-main` for a source checkout) instead of the hard-coded `1.0.0-dev`; the package now requires `composer-runtime-api ^2.0` for this (GL#71)
- `tools.rector.level` only accepts the levels with a shipped configuration, `typo3-13` and `typo3-14`. `typo3-11` and `typo3-12` were accepted, but silently ran the TYPO3 14 rules; they are now rejected by the schema ("Does not have a value in the enumeration"). Projects that set one of them should use `typo3-13` or their own `rector.php` (GL#74)

### Added
- Schema entry `tools.composer-normalize` (`enabled`, `paths`); `paths.scan` there replaces the directories searched for `composer.json` files (GL#49)
- Versioned Fractor configurations `config/fractor-typo3-13.php` and `config/fractor-typo3-14.php`, selected with `tools.fractor.level` (`typo3-13`, `typo3-14`, default `typo3-14`); `config/fractor.php` now targets TYPO3 v14 instead of v13 (GL#15, GL#48)

### Changed
- The tool runners get the scan paths and their warnings from the injected `ScanPathService` (replaces the static `ScanPathGuard` and `ScanPathWarnings`) and read PHPStan and TypoScript Lint configuration files through `ToolConfigFileReader` (GL#84)
- ADRs for decisions made in this release: process timeout (ADR-0009), removal of the package-level configuration source (ADR-0010), deprecated path options (ADR-0011), environment variables read by the shipped tool configurations (ADR-0012) (GL#84)

### Deprecated
- `paths.additional`, `paths.exclude_patterns`, `paths.tool_overrides` and `tools.<tool>.paths.additional` never had an effect. They are still accepted by the schema, but qt now prints a warning naming the option to use instead (`paths.scan`, `paths.exclude`, `tools.<tool>.paths`, `tools.<tool>.paths.scan`); they will be removed in 15.0 (GL#51, GL#58)

### Removed
- Unused class `Cpsit\QualityTools\Configuration\ConfigurationBuilder`. No command or runner used it; it generated Rector and Fractor configurations with TYPO3 13 rule sets and the PHP constraint `8.2.0-8.3.99` hardcoded. Use `Configuration::getResolvedPathsForTool()` and `Configuration::getToolConfig()` instead (GL#54)
- The configuration source "Package Configuration" (`packages/*/quality-tools.yaml`, `packages/*/.quality-tools.yaml`). It was documented, but these files were never read. The precedence level `package_config` and the unused `$packageRoot` argument of `ConfigurationHierarchy` are removed (GL#62)

## [14.0.1] - 2026-12-07

### Removed
- Unused requirement `phpunit/php-code-coverage` (GL#43). It pinned
  consuming projects to PHPUnit 11; projects can now use PHPUnit 12.

### Security
- Locked symfony/config, symfony/filesystem, symfony/mime and symfony/yaml
  updated to versions that fix CVE-2026-123824, CVE-2026-135803,
  CVE-2026-45070 and CVE-2026-123792

## [14.0.0] - 2026-09-06

### Added
- Initial TYPO3 v14 support on main branch
- CHANGELOG.md to track version history
- Versioning strategy documentation in README

### Changed
- Default Rector level set to 'typo3-14'
- Default TYPO3 version set to '14.0'
- All configuration templates updated to TYPO3 v14 defaults
- config/rector.php now points to rector-typo3-14.php

### Migration Notes
- Projects using TYPO3 v13 should use quality-tools ^13.0
- Projects using TYPO3 v14 should use quality-tools ^14.0
- The 13.x branch continues to receive bugfixes for TYPO3 v13

## [13.1.2] - 2026-09-06

### Fixed
- Complete Rector default level fix for 13.x release line
- Updated DEFAULT_RECTOR_LEVEL constant to 'typo3-13' in ConfigurationInterface
- Updated test expectations to match typo3-13 default

### Notes
- This release is available on the 13.x support branch
- Completes the fix started in 13.1.1

## [13.1.1] - 2026-09-05

### Fixed
- Corrected default Rector target to TYPO3 v13 for 13.x release line
- config/rector.php now points to rector-typo3-13.php

## [13.1.0] - 2026-09-04

### Added
- Versioned Rector configurations for TYPO3 v13 and v14
- config/rector-typo3-13.php for TYPO3 v13 rules
- config/rector-typo3-14.php for TYPO3 v14 rules
- Support for explicit version selection via --config flag
- ADR-0006: TYPO3-Aligned Trunk-Based Versioning and Branching Strategy

### Changed
- config/rector.php is now an alias pointing to active TYPO3 target
- Rector configuration supports explicit version targeting

## [13.0.0] - 2026-07-03

### Added
- Initial release with TYPO3-aligned versioning
- Complete CLI interface with 10 tool commands
- Unified YAML configuration system
- Flexible path configuration for complex project structures
- Dynamic resource optimization for all tools
- Configuration hierarchy support
- Preconfigured quality tools:
  - Rector (TYPO3-specific code modernization)
  - Fractor (TypoScript modernization)
  - PHPStan (static analysis at level 6)
  - PHP CS Fixer (TYPO3 coding standards)
  - TypoScript Lint
  - EditorConfig CLI
  - Composer Normalize

### Changed
- Version jump from 0.2.0 to 13.0.0 to align with TYPO3 versioning
- This is NOT the 13th major breaking change - see versioning strategy above

### Migration from 0.x
- The package now follows TYPO3-aligned versioning
- Use quality-tools ^13.0 for TYPO3 v13 projects
- All existing functionality from 0.2.0 is preserved

## [0.2.0] - Earlier

### Added
- MVP features and initial tool integration

## [0.1.0] - Earlier

### Added
- Initial experimental release

[Unreleased]: https://github.com/CPS-IT/quality-tools/compare/14.0.1...HEAD
[14.0.1]: https://github.com/CPS-IT/quality-tools/compare/14.0.0...14.0.1
[14.0.0]: https://github.com/CPS-IT/quality-tools/compare/13.1.2...14.0.0
[13.1.2]: https://github.com/CPS-IT/quality-tools/compare/13.1.1...13.1.2
[13.1.1]: https://github.com/CPS-IT/quality-tools/compare/13.1.0...13.1.1
[13.1.0]: https://github.com/CPS-IT/quality-tools/compare/13.0.0...13.1.0
[13.0.0]: https://github.com/CPS-IT/quality-tools/compare/0.2.0...13.0.0
[0.2.0]: https://github.com/CPS-IT/quality-tools/compare/0.1.0...0.2.0
[0.1.0]: https://github.com/CPS-IT/quality-tools/releases/tag/0.1.0
