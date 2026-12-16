<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tool\Runner;

use Cpsit\QualityTools\Configuration\ConfigurationInterface;
use Cpsit\QualityTools\Configuration\ConfigurationLoaderInterface;
use Cpsit\QualityTools\Messaging\OutputCollectorInterface;
use Cpsit\QualityTools\Service\MemoryOptimizer;
use Cpsit\QualityTools\Service\ProcessExecutor;
use Cpsit\QualityTools\Service\ProjectEnvironment;
use Cpsit\QualityTools\Tool\ExcludePaths;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunDescription;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunRequest;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunResult;
use Cpsit\QualityTools\Tool\ToolName;

final readonly class FractorRunner implements ToolRunnerInterface
{
    private const string DEFAULT_CONFIG_FILE = 'fractor.php';

    public function __construct(
        private ProcessExecutor $processExecutor,
        private ProjectEnvironment $projectEnv,
        private ConfigurationLoaderInterface $configLoader,
        private ?MemoryOptimizer $memoryOptimizer = null,
    ) {
    }

    public function supportedTools(): array
    {
        return [ToolName::Fractor->value];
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
                ToolName::Fractor->value,
                $targetPaths,
            );
        }

        return new ToolRunDescription(
            toolName: ToolName::Fractor->value,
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
        $configPath = $this->resolveConfigPath($request);
        $targetPaths = $this->resolveTargetPaths($request, $projectRoot);

        $command = [
            $this->projectEnv->getVendorBinPath() . '/fractor',
            'process',
        ];

        if ($request->dryRun) {
            $command[] = '--dry-run';
        }

        $command[] = '--config=' . $configPath;

        foreach ($targetPaths as $path) {
            $command[] = $path;
        }

        $environment = $_SERVER;

        // Pass resolved paths as environment variable for dynamic path support
        if ($request->pathOverride === null && $targetPaths !== []) {
            $environment['QT_DYNAMIC_PATHS'] = json_encode($targetPaths, JSON_THROW_ON_ERROR);
        }

        $environment[ExcludePaths::ENVIRONMENT_VARIABLE] = $this->resolveExcludePaths($projectRoot, $targetPaths);

        $command = $this->applyMemoryLimit($command, $targetPaths);

        $exitCode = $this->processExecutor->executeWithCollector(
            $command,
            $projectRoot,
            $environment,
            $collector,
        );

        return new ToolRunResult($exitCode);
    }

    /**
     * @param list<string> $command
     * @param list<string> $targetPaths
     *
     * @return list<string>
     */
    private function applyMemoryLimit(array $command, array $targetPaths): array
    {
        if ($this->memoryOptimizer === null) {
            return $command;
        }

        $memoryLimit = $this->memoryOptimizer->calculateMemoryLimit(
            ToolName::Fractor->value,
            $targetPaths,
        );

        return ['php', '-d', 'memory_limit=' . $memoryLimit, ...$command];
    }

    private function resolveConfigPath(ToolRunRequest $request): string
    {
        if ($request->configOverride !== null) {
            return $request->configOverride;
        }

        $projectRoot = $this->projectEnv->getProjectRoot();
        $discovered = $this->configLoader->resolveToolConfigPath($projectRoot, ToolName::Fractor->value);
        if ($discovered !== null) {
            return $discovered;
        }

        $fractorConfig = $this->configLoader->load($projectRoot)->getToolConfig(ToolName::Fractor->value);
        $level = $fractorConfig['level'] ?? ConfigurationInterface::DEFAULT_FRACTOR_LEVEL;
        if (!\in_array($level, ConfigurationInterface::ALLOWED_FRACTOR_LEVELS, true)) {
            $level = ConfigurationInterface::DEFAULT_FRACTOR_LEVEL;
        }

        $packageConfigDir = $this->projectEnv->getPackageConfigDir();
        $versionedConfig = $packageConfigDir . '/fractor-' . $level . '.php';

        if (file_exists($versionedConfig)) {
            return $versionedConfig;
        }

        return $packageConfigDir . '/' . self::DEFAULT_CONFIG_FILE;
    }

    /**
     * @return list<string>
     */
    private function resolveTargetPaths(ToolRunRequest $request, string $projectRoot): array
    {
        if ($request->pathOverride !== null) {
            return [$request->pathOverride];
        }

        $configuration = $this->configLoader->load($projectRoot);
        $paths = ScanPathGuard::resolvePaths($configuration, ToolName::Fractor->value);

        return $paths !== [] ? $paths : [$projectRoot];
    }

    /**
     * @param list<string> $targetPaths
     */
    private function resolveExcludePaths(string $projectRoot, array $targetPaths): string
    {
        return ExcludePaths::toEnvironmentValue(
            $this->configLoader->load($projectRoot)
                ->getResolvedExcludePathsForTool(ToolName::Fractor->value, $targetPaths),
        );
    }
}
