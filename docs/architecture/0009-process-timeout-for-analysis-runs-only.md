# [ADR-0009] Process Timeout for Analysis Runs Only

## Status

Accepted

## Context

qt runs each tool as a Symfony Process. Symfony stops a process after 60 seconds by default, which
aborted Rector and PHPStan runs on larger projects. Commit b4195d9 raised the limit to 300 seconds
for every tool process.

A fixed limit also applies to `fix:rector`, `fix:fractor`, `fix:php-cs-fixer` and `fix:composer`.
These commands change files. A run that is stopped while it writes can leave files partially
changed, and longer fix runs on large projects are expected. The timeout exception was not handled
and reached the generic "Unexpected Error" output (GL#82).

Helper processes, such as `phpstan dump-parameters`, have their own short limit of 60 seconds and
fall back to defaults when they fail.

## Decision

We will apply a process timeout only to runs that do not change files.

- Lint runs (`lint:*`, i.e. dry runs, and PHPStan and TypoScript Lint, which never change files)
  keep the limit of 300 seconds (`ProcessExecutor::PROCESS_TIMEOUT_SECONDS`).
- Fix runs (`fix:*`) have no timeout. `ProcessExecutor::timeoutFor()` derives the limit from the
  dry-run flag of the request; `executeWithCollector()` accepts `null` for no timeout.
- A timeout ends with a `ProcessException` (`ERROR_PROCESS_TIMEOUT`) that names the tool and the
  limit, and suggests running the tool directly. The error handler shows the help for process
  errors without the hint to check the tool installation, which does not apply to a timeout
  (GL#84).
- Helper processes keep their limit of 60 seconds. `executeAndCapture()` returns null for every
  process error, including a process that cannot be started.

## Consequences

### Positive Consequences
- Fix runs are not stopped while they write files.
- A lint run that hangs still ends, for example in CI.
- A timeout is reported as a qt error with a message instead of an unexpected exception.

### Negative Consequences
- A fix run that hangs runs until it is stopped by the user or by a CI job timeout.
- The limit for lint runs is fixed; a project whose analysis takes longer than 5 minutes has to
  narrow the paths or run the tool directly.

### Neutral Consequences
- The limit is not configurable. This can be added later if projects need it.

## Alternatives Considered

### Alternative 1: One timeout for all runs
- The state after b4195d9.
- Not chosen: it can stop a fix run while it writes files.

### Alternative 2: No timeout for any run
- Not chosen: a hanging analysis would block CI jobs that have no timeout of their own.

### Alternative 3: Configurable timeout in .quality-tools.yaml
- Not chosen for now: no project has asked for it, and it adds a configuration key and schema
  entry. Can be added without changing this decision.

## References

- GL#82: process timeout of 300 s also kills fix runs
- Commit b4195d9: raise the tool process timeout from 60 seconds to 5 minutes
- `src/Service/ProcessExecutor.php`
