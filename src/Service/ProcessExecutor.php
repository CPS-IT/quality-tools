<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Service;

use Cpsit\QualityTools\Exception\ProcessException;
use Cpsit\QualityTools\Messaging\OutputCollectorInterface;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Exception\RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Service responsible for executing processes with proper output handling.
 *
 * Handles process creation, execution, output forwarding, and exit code management
 * with support for verbose mode and error output handling.
 */
final readonly class ProcessExecutor
{
    /**
     * Timeout for runs that only analyse (lint commands). Analysis tools
     * legitimately run for minutes on larger projects, so Symfony's default
     * of 60 seconds would abort them. Runs that change files have no
     * timeout, so that a tool is not stopped while writing (ADR-0009).
     */
    public const int PROCESS_TIMEOUT_SECONDS = 300;

    /**
     * Helper processes, such as reading a tool's resolved configuration,
     * finish within seconds.
     */
    public const int HELPER_TIMEOUT_SECONDS = 60;

    private const string TIMEOUT_MESSAGE = '%s was stopped after %d seconds, the process timeout of qt for analysis runs';

    private const string TIMEOUT_TROUBLESHOOTING = 'Run the tool directly to analyse without timeout';

    /** @var \Closure(list<string>, string, array<string, string>): Process */
    private \Closure $processFactory;

    /**
     * @param (\Closure(list<string>, string, array<string, string>): Process)|null $processFactory
     */
    public function __construct(
        ?\Closure $processFactory = null,
    ) {
        $this->processFactory = $processFactory
            ?? static fn (array $command, string $cwd, array $env): Process => new Process($command, $cwd, $env);
    }

    /**
     * The process timeout for a tool run: none for runs that change files.
     */
    public static function timeoutFor(bool $dryRun): ?int
    {
        return $dryRun ? self::PROCESS_TIMEOUT_SECONDS : null;
    }

    /**
     * Execute a process forwarding output to an OutputCollector.
     *
     * @param list<string>          $command
     * @param array<string, string> $environment
     * @param int|null              $timeoutSeconds null for no timeout
     *
     * @throws ProcessException if the process exceeds the timeout
     */
    public function executeWithCollector(
        array $command,
        string $workingDirectory,
        array $environment,
        OutputCollectorInterface $collector,
        ?int $timeoutSeconds = self::PROCESS_TIMEOUT_SECONDS,
    ): int {
        $process = ($this->processFactory)($command, $workingDirectory, $environment);
        $process->setTimeout($timeoutSeconds);

        try {
            $process->run(function (string $type, string $buffer) use ($collector): void {
                if ($type === Process::ERR) {
                    $collector->writeError($buffer);
                } else {
                    $collector->write($buffer);
                }
            });
        } catch (ProcessTimedOutException $exception) {
            throw new ProcessException(\sprintf(self::TIMEOUT_MESSAGE, basename($command[0] ?? 'The tool'), $timeoutSeconds ?? 0), ProcessException::ERROR_PROCESS_TIMEOUT, $exception, [self::TIMEOUT_TROUBLESHOOTING]);
        }

        return $process->getExitCode() ?? 1;
    }

    /**
     * Execute a short helper process and return its standard output.
     *
     * Returns null if the process cannot be started, times out or fails, so
     * callers can fall back to a default.
     *
     * @param list<string>          $command
     * @param array<string, string> $environment
     */
    public function executeAndCapture(
        array $command,
        string $workingDirectory,
        array $environment,
        int $timeoutSeconds = self::HELPER_TIMEOUT_SECONDS,
    ): ?string {
        $process = ($this->processFactory)($command, $workingDirectory, $environment);
        $process->setTimeout($timeoutSeconds);

        try {
            $process->run();
        } catch (RuntimeException) {
            // Includes a process that cannot be started and a timeout
            return null;
        }

        if ($process->getExitCode() !== 0) {
            return null;
        }

        return $process->getOutput();
    }
}
