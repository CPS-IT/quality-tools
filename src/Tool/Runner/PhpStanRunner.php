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
use Symfony\Component\Filesystem\Path;

final readonly class PhpStanRunner implements ToolRunnerInterface
{
    private const string DEFAULT_CONFIG_FILE = 'phpstan.neon';
    private const string OPTION_LEVEL = 'level';
    private const string OPTION_MEMORY_LIMIT = 'memory-limit';
    private const string CONFIG_LEVEL = 'level';
    private const string CONFIG_MEMORY_LIMIT = 'memory_limit';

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

        $metrics = $this->memoryOptimizer?->analyzeAndAggregate($targetPaths);
        $memoryLimit = $this->resolveMemoryLimit($request, $this->getToolConfig($projectRoot), $targetPaths);

        return new ToolRunDescription(
            toolName: ToolName::PhpStan->value,
            configPath: $configPath,
            targetPaths: $targetPaths,
            metrics: $metrics,
            memoryLimit: $memoryLimit,
            warnings: ScanPathWarnings::collect($this->configLoader, $projectRoot, $request),
        );
    }

    public function run(ToolRunRequest $request, OutputCollectorInterface $collector): ToolRunResult
    {
        $projectRoot = $this->projectEnv->getProjectRoot();
        $targetPaths = $this->resolveTargetPaths($request, $projectRoot);

        $configPath = $this->resolveConfigPath($request);
        $temporaryConfigPath = null;

        $configuration = $this->configLoader->load($projectRoot);
        $toolConfig = $configuration->getToolConfig(ToolName::PhpStan->value);
        $excludePaths = $configuration->getResolvedExcludePathsForTool(ToolName::PhpStan->value, $targetPaths);

        // If multiple paths or exclude paths, create a temporary neon config
        // that includes the base config and sets paths and excludePaths
        if (\count($targetPaths) > 1 || $excludePaths !== []) {
            $temporaryConfigPath = $this->createTemporaryConfig(
                $this->toAbsolutePath($configPath, $projectRoot),
                $targetPaths,
                $excludePaths,
            );
        }

        $actualConfigPath = $temporaryConfigPath ?? $configPath;

        $command = [
            $this->projectEnv->getVendorBinPath() . '/phpstan',
            'analyse',
            '--configuration=' . $actualConfigPath,
        ];

        $level = $this->resolveLevel($request, $toolConfig);
        if ($level !== null) {
            $command[] = '--level=' . $level;
        }

        $memoryLimit = $this->resolveMemoryLimit($request, $toolConfig, $targetPaths);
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

        return ScanPathGuard::resolvePaths($this->configLoader->load($projectRoot), ToolName::PhpStan->value);
    }

    /**
     * @return array<string, mixed>
     */
    private function getToolConfig(string $projectRoot): array
    {
        return $this->configLoader->load($projectRoot)->getToolConfig(ToolName::PhpStan->value);
    }

    /**
     * Resolve the analysis level: the command line option takes precedence over
     * tools.phpstan.level. Without either, the level of the neon config applies.
     *
     * @param array<string, mixed> $toolConfig
     */
    private function resolveLevel(ToolRunRequest $request, array $toolConfig): ?string
    {
        $level = $request->toolOptions[self::OPTION_LEVEL] ?? $toolConfig[self::CONFIG_LEVEL] ?? null;

        return $level !== null ? (string) $level : null;
    }

    /**
     * Resolve the memory limit: the command line option takes precedence over
     * tools.phpstan.memory_limit; without either, it is auto-calculated if a
     * MemoryOptimizer is available.
     *
     * @param array<string, mixed> $toolConfig
     * @param list<string>         $targetPaths
     */
    private function resolveMemoryLimit(ToolRunRequest $request, array $toolConfig, array $targetPaths): ?string
    {
        $explicit = $request->toolOptions[self::OPTION_MEMORY_LIMIT] ?? $toolConfig[self::CONFIG_MEMORY_LIMIT] ?? null;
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
     * The temporary config lives in the system temp directory, so a relative
     * path to the base config has to be made absolute to stay resolvable.
     */
    private function toAbsolutePath(string $path, string $projectRoot): string
    {
        if (Path::isAbsolute($path)) {
            return $path;
        }

        return Path::makeAbsolute($path, $projectRoot);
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
            // "paths!" replaces the paths of the included config instead of merging with them
            $content .= "    paths!:\n" . $this->formatNeonList($paths, 8);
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
