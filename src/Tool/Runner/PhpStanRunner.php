<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tool\Runner;

use Cpsit\QualityTools\Configuration\ConfigurationLoaderInterface;
use Cpsit\QualityTools\Messaging\OutputCollectorInterface;
use Cpsit\QualityTools\Service\MemoryOptimizer;
use Cpsit\QualityTools\Service\ProcessExecutor;
use Cpsit\QualityTools\Service\ProjectEnvironment;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunDescription;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunRequest;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunResult;
use Cpsit\QualityTools\Tool\ToolName;

final readonly class PhpStanRunner implements ToolRunnerInterface
{
    private const string DEFAULT_CONFIG_FILE = 'phpstan.neon';

    public function __construct(
        private ProcessExecutor $processExecutor,
        private ProjectEnvironment $projectEnv,
        private ConfigurationLoaderInterface $configLoader,
        private ?MemoryOptimizer $memoryOptimizer = null,
    ) {
    }

    public function supportedTools(): array
    {
        return [ToolName::PhpStan->value];
    }

    public function describe(ToolRunRequest $request): ToolRunDescription
    {
        $projectRoot = $this->projectEnv->getProjectRoot();
        $configPath = $this->resolveConfigPath($request);
        $targetPaths = $this->resolveTargetPaths($request, $projectRoot);

        $metrics = null;
        $memoryLimit = null;
        if ($this->memoryOptimizer !== null) {
            $metrics = $this->memoryOptimizer->analyzeAndAggregate($targetPaths);
            $memoryLimit = $this->memoryOptimizer->calculateMemoryLimit(
                ToolName::PhpStan->value,
                $targetPaths,
            );
        }

        return new ToolRunDescription(
            toolName: ToolName::PhpStan->value,
            configPath: $configPath,
            targetPaths: $targetPaths,
            metrics: $metrics,
            memoryLimit: $memoryLimit,
        );
    }

    public function run(ToolRunRequest $request, OutputCollectorInterface $collector): ToolRunResult
    {
        $projectRoot = $this->projectEnv->getProjectRoot();
        $targetPaths = $this->resolveTargetPaths($request, $projectRoot);

        $configPath = $this->resolveConfigPath($request);
        $temporaryConfigPath = null;

        $excludePaths = $this->configLoader->load($projectRoot)
            ->getResolvedExcludePathsForTool(ToolName::PhpStan->value, $targetPaths);

        // If multiple paths or exclude paths, create a temporary neon config
        // that includes the base config and sets paths and excludePaths
        if (\count($targetPaths) > 1 || $excludePaths !== []) {
            $temporaryConfigPath = $this->createTemporaryConfig($configPath, $targetPaths, $excludePaths);
        }

        $actualConfigPath = $temporaryConfigPath ?? $configPath;

        $command = [
            $this->projectEnv->getVendorBinPath() . '/phpstan',
            'analyse',
            '--configuration=' . $actualConfigPath,
        ];

        $level = $request->toolOptions['level'] ?? null;
        if ($level !== null) {
            $command[] = '--level=' . $level;
        }

        $memoryLimit = $this->resolveMemoryLimit($request, $targetPaths);
        if ($memoryLimit !== null) {
            $command[] = '--memory-limit=' . $memoryLimit;
        }

        // For single path, pass it directly on the command line
        if ($temporaryConfigPath === null && \count($targetPaths) === 1) {
            $command[] = $targetPaths[0];
        }

        try {
            $exitCode = $this->processExecutor->executeWithCollector(
                $command,
                $projectRoot,
                $_SERVER,
                $collector,
            );
        } finally {
            if ($temporaryConfigPath !== null && file_exists($temporaryConfigPath)) {
                unlink($temporaryConfigPath);
            }
        }

        return new ToolRunResult($exitCode);
    }

    private function resolveConfigPath(ToolRunRequest $request): string
    {
        if ($request->configOverride !== null) {
            return $request->configOverride;
        }

        $projectRoot = $this->projectEnv->getProjectRoot();
        $discovered = $this->configLoader->resolveToolConfigPath($projectRoot, ToolName::PhpStan->value);
        if ($discovered !== null) {
            return $discovered;
        }

        return $this->projectEnv->getPackageConfigDir() . '/' . self::DEFAULT_CONFIG_FILE;
    }

    /**
     * @return list<string>
     */
    private function resolveTargetPaths(ToolRunRequest $request, string $projectRoot): array
    {
        if ($request->pathOverride !== null) {
            return [$request->pathOverride];
        }

        return $this->configLoader->load($projectRoot)->getResolvedPathsForTool(ToolName::PhpStan->value);
    }

    /**
     * Resolve the memory limit: explicit toolOption takes precedence,
     * otherwise auto-calculate if MemoryOptimizer is available.
     *
     * @param list<string> $targetPaths
     */
    private function resolveMemoryLimit(ToolRunRequest $request, array $targetPaths): ?string
    {
        $explicit = $request->toolOptions['memory-limit'] ?? null;
        if ($explicit !== null) {
            return (string) $explicit;
        }

        if ($this->memoryOptimizer === null) {
            return null;
        }

        return $this->memoryOptimizer->calculateMemoryLimit(
            ToolName::PhpStan->value,
            $targetPaths,
        );
    }

    /**
     * Create a temporary neon config that includes the base config and sets paths and excludePaths.
     *
     * The exclude paths only exclude files from analysis ("analyse"), so PHPStan can
     * still discover classes in them, e.g. in vendor/.
     *
     * @param list<string> $paths
     * @param list<string> $excludePaths
     */
    private function createTemporaryConfig(string $baseConfigPath, array $paths, array $excludePaths): string
    {
        $content = \sprintf("includes:\n    - %s\n\nparameters:\n", $baseConfigPath);

        if ($paths !== []) {
            $content .= "    paths:\n" . $this->formatNeonList($paths, 8);
        }

        if ($excludePaths !== []) {
            $content .= "    excludePaths:\n        analyse:\n" . $this->formatNeonList($excludePaths, 12);
        }

        $tempFile = tempnam(sys_get_temp_dir(), 'phpstan_') . '.neon';
        file_put_contents($tempFile, $content);

        return $tempFile;
    }

    /**
     * @param list<string> $entries
     */
    private function formatNeonList(array $entries, int $indentation): string
    {
        $prefix = str_repeat(' ', $indentation) . '- ';

        return implode('', array_map(static fn (string $entry): string => $prefix . $entry . "\n", $entries));
    }
}
