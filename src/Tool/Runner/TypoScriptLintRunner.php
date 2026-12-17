<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tool\Runner;

use Cpsit\QualityTools\Configuration\ConfigurationLoaderInterface;
use Cpsit\QualityTools\Messaging\OutputCollectorInterface;
use Cpsit\QualityTools\Service\ProcessExecutor;
use Cpsit\QualityTools\Service\ProjectEnvironment;
use Cpsit\QualityTools\Tool\ExcludePaths;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunDescription;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunRequest;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunResult;
use Cpsit\QualityTools\Tool\ToolName;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

final readonly class TypoScriptLintRunner implements ToolRunnerInterface
{
    private const string DEFAULT_CONFIG_FILE = 'typoscript-lint.yml';

    /** File patterns of the shipped configuration, used if a configuration cannot be parsed */
    private const array DEFAULT_FILE_PATTERNS = ['*.typoscript', '*.tsconfig'];

    private const string ALL_PATHS_EXCLUDED_MESSAGE = 'Nothing to lint: all scan paths are excluded by paths.exclude.';

    public function __construct(
        private ProcessExecutor $processExecutor,
        private ProjectEnvironment $projectEnv,
        private ConfigurationLoaderInterface $configLoader,
    ) {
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
            warnings: ScanPathWarnings::collect($this->configLoader, $projectRoot, $request),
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
            $targetPaths = ExcludePaths::splitAround($targetPaths, $excludePaths, $this->readFilePatterns($configPath));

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

    /**
     * A configuration that cannot be parsed falls back to the default file
     * patterns; typoscript-lint then reports the parse error itself.
     *
     * @return list<string>
     */
    private function readFilePatterns(string $configPath): array
    {
        if (!is_file($configPath)) {
            return [];
        }

        try {
            $config = Yaml::parseFile($configPath);
        } catch (ParseException) {
            return self::DEFAULT_FILE_PATTERNS;
        }

        $patterns = \is_array($config) && \is_array($config['filePatterns'] ?? null) ? $config['filePatterns'] : [];

        return array_values(array_filter($patterns, \is_string(...)));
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
        if ($request->pathOverride !== null) {
            return [$request->pathOverride];
        }

        $configuration = $this->configLoader->load($projectRoot);

        return ScanPathGuard::resolvePaths($configuration, ToolName::TypoScriptLint->value);
    }
}
