# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Information
- TYPO3 quality tools package for code analysis and refactoring
- Composer package: `cpsit/quality-tools`
- Targets PHP 8.3+ and TYPO3 v14 by default; TYPO3 v13 via `tools.rector.level` / `tools.fractor.level` (`typo3-13`)
- Collection of preconfigured quality assurance tools for TYPO3 projects
- **CLI interface** - Use `vendor/bin/qt` commands as shortcuts
- **Status: Completed MVP** - 10 tool commands (6 lint, 4 fix) plus `config:init`, `config:show`, `config:validate`

## Architecture
This package provides standardized configurations for:
- **Rector**: TYPO3-specific code modernization and automated refactoring
- **Fractor**: TYPO3-specific TypoScript and code modernization
- **PHPStan**: Static analysis at level 6 for PHP code quality
- **PHP CS Fixer**: Code style fixing based on TYPO3 coding standards
- **TypoScript Lint**: Linting for TYPO3 TypoScript files
- **Composer Normalize**: Composer.json normalization

EditorConfig CLI (`armin/editorconfig-cli`) is installed as a dependency, but qt has no command or shipped configuration for it.

## Configuration Files
All tools are preconfigured in the `config/` directory:
- `rector.php` - alias for `rector-typo3-14.php` (TYPO3 14); `rector-typo3-13.php` targets TYPO3 13. `tools.rector.level` selects the file. The PHP version comes from `project.php_version` (default 8.3)
- `fractor.php` - alias for `fractor-typo3-14.php` (TYPO3 14); `fractor-typo3-13.php` targets TYPO3 13. `tools.fractor.level` selects the file
- `phpstan.neon` - PHPStan configuration at level 6
- `php-cs-fixer.php` - TYPO3 coding standards configuration
- `typoscript-lint.yml` - TypoScript linting rules with 2-space indentation

## Tool Usage Commands

**CLI Commands (Recommended):**
Use the simple `qt` command shortcuts:
```bash
# Lint commands (analysis only)
vendor/bin/qt lint:rector          # Rector dry-run analysis
vendor/bin/qt lint:phpstan         # PHPStan static analysis
vendor/bin/qt lint:php-cs-fixer    # PHP CS Fixer analysis
vendor/bin/qt lint:fractor         # Fractor TypoScript analysis
vendor/bin/qt lint:typoscript      # TypoScript Lint validation
vendor/bin/qt lint:composer        # Composer.json validation

# Fix commands (apply changes)
vendor/bin/qt fix:rector           # Apply Rector fixes
vendor/bin/qt fix:php-cs-fixer     # Apply PHP CS Fixer fixes
vendor/bin/qt fix:fractor          # Apply Fractor fixes
vendor/bin/qt fix:composer         # Normalize composer.json

# All lint/fix commands support --help, --path and --verbose;
# all except lint:composer and fix:composer also support --config.
# lint:phpstan additionally has --level and --memory-limit.
vendor/bin/qt lint:phpstan --help
```

**Direct Tool Access (Alternative):**
These commands should be run from the TYPO3 project root (not this package directory):

### Rector (PHP Code Modernization)
```bash
# Dry run to see proposed changes
app/vendor/bin/rector -c app/vendor/cpsit/quality-tools/config/rector.php --dry-run

# Apply changes
app/vendor/bin/rector -c app/vendor/cpsit/quality-tools/config/rector.php
```

### Fractor (TypoScript Modernization)
```bash
# Dry run to see proposed changes
app/vendor/bin/fractor process --dry-run -c app/vendor/cpsit/quality-tools/config/fractor.php

# Apply changes
app/vendor/bin/fractor process -c app/vendor/cpsit/quality-tools/config/fractor.php
```

### PHPStan (Static Analysis)
```bash
# Analyze with default configuration
app/vendor/bin/phpstan analyse -c app/vendor/cpsit/quality-tools/config/phpstan.neon

# Custom level
app/vendor/bin/phpstan analyse -c app/vendor/cpsit/quality-tools/config/phpstan.neon --level=2

# Custom path
app/vendor/bin/phpstan analyse -c phpstan.neon ./path/to/extension
```

### PHP CS Fixer (Code Style)
```bash
# Dry run to see proposed changes
app/vendor/bin/php-cs-fixer fix --dry-run --config=app/vendor/cpsit/quality-tools/config/php-cs-fixer.php

# Fix code style issues
app/vendor/bin/php-cs-fixer fix --config=app/vendor/cpsit/quality-tools/config/php-cs-fixer.php
```

### TypoScript Lint
```bash
# Lint all TypoScript files
vendor/bin/typoscript-lint -c vendor/cpsit/quality-tools/config/typoscript-lint.yml

# Custom path
vendor/bin/typoscript-lint -c vendor/cpsit/quality-tools/config/typoscript-lint.yml ./path/to/extension/Configuration/TypoScript/
```

## Path Configuration

### Standard Path Detection
qt uses the nearest directory with a `composer.json` as project root (see `docs/user-guide/project-detection.md`) and by default scans, for all tools:
- `config/system/` - System configuration files
- `packages/` - Custom packages and extensions

`config/sites/` is scanned only when Fractor is run directly with the shipped `config/fractor.php`. With qt, add it to `tools.fractor.paths.scan`.

### Path Configuration
`paths.scan` replaces the default scan paths (`packages/`, `config/system/`). Entries are relative to the project root:

- **Directory entries**: `src/`, `custom-extensions/` (everything below, recursively)
- **Glob entries**: `packages/*/Classes`, `vendor/cpsit/*/Classes` (PHP `glob()`; `**` is not recursive and acts like `*`)
- **Vendor entries**: `vendor/cpsit/*/Classes` or the namespace form `cpsit/*/Classes`, both resolved in the detected vendor directory (also a custom `vendor-dir` such as `app/vendor`)
- **Exclusions**: `paths.exclude`, root-relative, e.g. `packages/legacy/*`, `packages/*/Tests`

**Tool-specific paths:**
```yaml
# Example .quality-tools.yaml
quality-tools:
  paths:
    scan:
      - "packages/"
      - "config/system/"
      - "vendor/cpsit/*/Classes"          # Classes/ of vendor packages
    exclude:
      - "packages/legacy/*"               # Exclude legacy packages

  tools:
    fractor:
      paths:
        scan:
          - "config/sites/"               # Replaces the global scan paths for Fractor
    phpstan:
      paths:
        exclude:
          - "packages/experimental/*"     # Added to paths.exclude for PHPStan
```

The options `paths.additional`, `paths.exclude_patterns`, `paths.tool_overrides` and `tools.<tool>.paths.additional` have no effect and are deprecated. They will be removed in 15.0. Use `paths.scan`, `paths.exclude` and `tools.<tool>.paths` instead.

**Use Cases:**
- **Monorepos**: Scan several applications with entries like `apps/*/src`
- **Custom Vendor Packages**: Include company packages with `vendor/company/*/Classes`
- **Legacy Projects**: Include `legacy/` in `paths.scan` and exclude deprecated parts with `paths.exclude`
- **Non-Standard Structures**: Replace `paths.scan` with the directories of your layout

## Quality Standards
- PHP version: 8.3+ (configured in Rector)
- TYPO3 version: 14.x by default, 13.4.x with level `typo3-13` (configured in Rector ExtEmConf)
- PHPStan level: 6 (strict analysis)
- Indentation: 2 spaces for TypoScript, follows TYPO3 standards for PHP
- maintain the highest possible code quality, all linting commands must succeed before committing
- Code style: TYPO3 coding standards via php-cs-fixer

## Code Quality Standards
- **String Constants**: Replace repeated string literals with typed class constants
  - Use `private const string KEY_NAME = 'value'` for string constants
  - Use `private const int KEY_NAME = 123` for integer constants
  - Use `private const array KEY_NAME = [...]` for array constants
  - Group related constants logically within classes
  - Always use descriptive, SCREAMING_SNAKE_CASE names for constants

## Architecture Decision Records (ADRs)

**Purpose**: Document significant architectural decisions to maintain project knowledge and rationale over time.

**Location**: `docs/architecture/` - All ADRs are stored here with sequential numbering (0001-, 0002-, etc.)

**Template**: Use `docs/.templates/adr.md` as the starting point for new ADRs

**When to Create an ADR**:
- Making a significant architectural choice with multiple alternatives
- Choosing between different design patterns or approaches
- Decisions that affect system-wide behavior or structure
- Trade-offs that future maintainers need to understand
- Deviations from standard practices that require justification

**ADR Structure**:
1. **Status**: Proposed, Accepted, Deprecated, or Superseded
2. **Context**: The issue or situation motivating the decision
3. **Decision**: The chosen approach stated clearly
4. **Consequences**: Positive, negative, and neutral impacts
5. **Alternatives Considered**: Other options evaluated and why they were rejected

**Naming Convention**: `NNNN-descriptive-title.md` where NNNN is a zero-padded sequential number

**Examples**:
- `0001-context-aware-security-validation.md`
- `0002-security-at-entry-points.md`
- `0003-code-duplication-elimination-through-refactoring.md`

**Best Practices**:
- Write ADRs at the time of decision, not retroactively
- Keep ADRs concise but complete (1-2 pages typical)
- Use clear, technical language without jargon
- Link to related ADRs and external documentation
- Never delete ADRs - mark them as Deprecated or Superseded instead

## Implementation Completion Standards

**CRITICAL:** Implementation of features and bug fixing is **NOT** finished before any failing tests and linting issues are fixed.

**MANDATORY PRE-DEVELOPMENT REQUIREMENT:**
- **ALL linting issues MUST be resolved BEFORE starting any new feature, issue, or bugfix work**
- Run `composer lint` and `composer sca` to ensure clean starting state
- No development work proceeds with existing quality violations

**Definition of Done:**
- All tasks in the current feature specification are completed
- All success criteria are met
- All unit tests must pass
- All integration tests must pass
- **ALL linting checks must pass without errors or warnings:**
  - `composer lint:composer` - Composer.json validation
  - `composer lint:editorconfig` - File formatting compliance
  - `composer lint:php` - PHP coding standards
  - `composer lint:rector` - Code modernization compliance
  - `composer sca:php` - Static analysis at level 6
- Code coverage requirements must be met
- Documentation must be updated and accurate

**Quality Gate Requirements:**
- No failing test suites
- Zero linting errors across all tools
- Zero PHPStan issues above level 6
- Proper error handling and edge case coverage
- All quality metrics are maintained or improved

**Quality Tools Package Standard:**
As a package that provides quality assurance tools, we maintain the highest standards and serve as an exemplar of best practices. Every commit must demonstrate excellence in code quality.

## Communication Guidelines

**Tone and Language:**

- Maintain modest, factual tone without boasting or business hyperbole
- Use precise technical language without exaggeration
- Avoid superlatives and marketing-style claims
- Focus on concrete capabilities rather than promotional language

**Timeline References:**

- Avoid specific "Week X" statements in planning documents
- Use relative terms like "initial phase", "later phase", "after prototype validation"
- Focus on dependencies and logical sequencing rather than calendar commitments

# CRITICAL FORMATTING REQUIREMENTS

**NO UNICODE CHARACTERS EVER:**

- **NEVER** use Unicode icons, symbols, or special characters in any files
- **NEVER** use checkmarks (✓, ✅), crosses (✗, ❌), arrows (→), or any emoji
- **NEVER** use special Unicode bullets (•, ◦, ▪) or decorative characters
- Use only standard ASCII characters: letters, numbers, basic punctuation
- Use text alternatives: "Completed", "Done", "Failed", "Todo", "[x]", "[ ]"
- This applies to ALL files: code, documentation, comments, commit messages

**Acceptable Alternatives:**
- Instead of ✅: "Completed", "Done", "[x]"
- Instead of ❌: "Failed", "Error", "[ ]"
- Instead of →: "->" or "to"
- Instead of •: "-" or "*"
- Instead of any emoji: descriptive text
