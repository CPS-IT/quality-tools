<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tests\Support;

use Cpsit\QualityTools\Service\ProcessExecutor;

/**
 * Data providers for the process timeout of tool runs (ADR-0009).
 */
final class ProcessTimeoutProvider
{
    /**
     * Runners that change files: timeout only for lint runs.
     *
     * @return array<string, array{0: bool, 1: int|null}>
     */
    public static function timeoutOnlyForDryRun(): array
    {
        return [
            'lint run' => [true, ProcessExecutor::PROCESS_TIMEOUT_SECONDS],
            'fix run' => [false, null],
        ];
    }

    /**
     * Runners that never change files: always the timeout.
     *
     * @return array<string, array{0: bool, 1: int}>
     */
    public static function timeoutAlways(): array
    {
        return [
            'dry run' => [true, ProcessExecutor::PROCESS_TIMEOUT_SECONDS],
            'run without dry run flag' => [false, ProcessExecutor::PROCESS_TIMEOUT_SECONDS],
        ];
    }
}
