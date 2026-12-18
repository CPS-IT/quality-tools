<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tool\Runner;

use Cpsit\QualityTools\Configuration\ConfigurationLoaderInterface;
use Cpsit\QualityTools\Messaging\OutputCollectorInterface;
use Cpsit\QualityTools\Service\ProcessExecutor;
use Cpsit\QualityTools\Service\ProjectEnvironment;
use Cpsit\QualityTools\Service\ScanPathService;
use Cpsit\QualityTools\Service\ToolConfigFileReader;
use Cpsit\QualityTools\Tool\ExcludePaths;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunDescription;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunRequest;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunResult;
use Cpsit\QualityTools\Tool\ToolName;

final readonly class TypoScriptLintRunner implements ToolRunnerInterface
{
    private const string DEFAULT_CONFIG_FILE = 'typoscript-lint.yml';

    private const string ALL_PATHS_EXCLUDED_MESSAGE = 'Nothing to lint: all scan paths are excluded by paths.exclude.';

    private ScanPathService $scanPathService;

    private ToolConfigFileReader $toolConfigFileReader;

    public function __construct(
        private ProcessExecutor $processExecutor,
        private ProjectEnvironment $projectEnv,
        private ConfigurationLoaderInterface $configLoader,
        ?ScanPathService $scanPathService = null,
        ?ToolConfigFileReader $toolConfigFileReader = null,
    ) {
        $this->scanPathService = $scanPathService ?? new ScanPathService($configLoader);
        $this->toolConfigFileReader = $toolConfigFileReader ?? new ToolConfigFileReader($processExecutor, $projectEnv);
    }

    public function supportedTools(): array
    {
        return [ToolName::TypoScriptLint->value];
    }

    public function describe(ToolRunRequest $request): ToolRunDescription
    {
        $projectRoot = $this->projectEnv->getProjectRoot();
        $configPath = $this->resolveConfigPath($request);
        $targetPaths = $this->resolveTargetPaths($request, $projectRoot);

        return new ToolRunDescription(
            toolName: ToolName::TypoScriptLint->value,
            configPath: $configPath,
            targetPaths: $targetPaths,
            metrics: null,
            memoryLimit: null,
            warnings: $this->scanPathService->collectWarnings($request, $projectRoot),
        );
    }

    public function run(ToolRunRequest $request, OutputCollectorInterface $collector): ToolRunResult
    {
        $projectRoot = $this->projectEnv->getProjectRoot();
        $configPath = $this->resolveConfigPath($request);
        $targetPaths = $this->resolveTargetPaths($request, $projectRoot);

        $excludePaths = $this->configLoader->load($projectRoot)
            ->getResolvedExcludePathsForTool(ToolName::TypoScriptLint->value, $targetPaths);
        if ($excludePaths !== [] && $targetPaths !== []) {
            // TypoScript Lint matches its excludePatterns against file names only,
            // so the paths are split around the excluded directories (ADR-0007)
            $targetPaths = ExcludePaths::splitAround($targetPaths, $excludePaths, $this->toolConfigFileReader->readTypoScriptFilePatterns($configPath));

            // Without path arguments, typoscript-lint would lint the paths of its
            // configuration, including the excluded directories
            if ($targetPaths === []) {
                $collector->write(self::ALL_PATHS_EXCLUDED_MESSAGE);

                return new ToolRunResult(0);
            }
        }

        $command = [
            $this->projectEnv->getVendorBinPath() . '/typoscript-lint',
            '-c',
            $configPath,
        ];

        foreach ($targetPaths as $path) {
            $command[] = $path;
        }

        $exitCode = $this->processExecutor->executeWithCollector(
            $command,
            $projectRoot,
            $_SERVER,
            $collector,
        );

        return new ToolRunResult($exitCode);
    }

    private function resolveConfigPath(ToolRunRequest $request): string
    {
        if ($request->configOverride !== null) {
            return $request->configOverride;
        }

        $projectRoot = $this->projectEnv->getProjectRoot();
        $discovered = $this->configLoader->resolveToolConfigPath($projectRoot, ToolName::TypoScriptLint->value);
        if ($discovered !== null) {
            return $discovered;
        }

        return $this->projectEnv->getVendorPath()
            . '/cpsit/quality-tools/config/' . self::DEFAULT_CONFIG_FILE;
    }

    /**
     * @return list<string>
     */
    private function resolveTargetPaths(ToolRunRequest $request, string $projectRoot): array
    {
        return $this->scanPathService->resolveTargetPaths($request, $projectRoot);
    }
}
