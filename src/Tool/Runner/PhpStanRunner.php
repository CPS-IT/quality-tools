<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tool\Runner;

use Cpsit\QualityTools\Configuration\ConfigurationLoaderInterface;
use Cpsit\QualityTools\Exception\FileSystemException;
use Cpsit\QualityTools\Messaging\OutputCollectorInterface;
use Cpsit\QualityTools\Service\MemoryOptimizer;
use Cpsit\QualityTools\Service\ProcessExecutor;
use Cpsit\QualityTools\Service\ProjectEnvironment;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunDescription;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunRequest;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunResult;
use Cpsit\QualityTools\Tool\ToolName;
use Symfony\Component\Filesystem\Path;

final class PhpStanRunner implements ToolRunnerInterface
{
    private const string DEFAULT_CONFIG_FILE = 'phpstan.neon';
    private const string OPTION_LEVEL = 'level';
    private const string OPTION_MEMORY_LIMIT = 'memory-limit';
    private const string CONFIG_LEVEL = 'level';
    private const string CONFIG_MEMORY_LIMIT = 'memory_limit';
    private const string PARAMETER_PATHS = 'paths';
    private const string TEMPORARY_FILE_PREFIX = 'phpstan_';
    private const string TEMPORARY_FILE_SUFFIX = '.neon';

    /** fnmatch bracket expressions for characters that PHPStan would read as pattern */
    private const array FNMATCH_LITERALS = ['[' => '[[]', '*' => '[*]', '?' => '[?]'];

    /**
     * parameters.paths read from a PHPStan configuration, keyed by config path
     * and project root, so describe() and run() start "dump-parameters" once.
     *
     * @var array<string, list<string>>
     */
    private array $configuredPaths = [];

    public function __construct(
        private readonly ProcessExecutor $processExecutor,
        private readonly ProjectEnvironment $projectEnv,
        private readonly ConfigurationLoaderInterface $configLoader,
        private readonly ?MemoryOptimizer $memoryOptimizer = null,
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

        $estimationPaths = $this->memoryOptimizer !== null
            ? $this->resolveEstimationPaths($targetPaths, $configPath, $projectRoot)
            : [];
        $metrics = $this->memoryOptimizer?->analyzeAndAggregate($estimationPaths);
        $memoryLimit = $this->resolveExplicitMemoryLimit($request, $this->getToolConfig($projectRoot))
            ?? $this->memoryOptimizer?->calculateMemoryLimit(ToolName::PhpStan->value, $estimationPaths);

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

        $memoryLimit = $this->resolveExplicitMemoryLimit($request, $toolConfig)
            ?? $this->memoryOptimizer?->calculateMemoryLimit(
                ToolName::PhpStan->value,
                $this->resolveEstimationPaths($targetPaths, $configPath, $projectRoot),
            );

        try {
            // If multiple paths or exclude paths, create a temporary neon config
            // that includes the base config and sets paths and excludePaths
            if (\count($targetPaths) > 1 || $excludePaths !== []) {
                $temporaryConfigPath = $this->createTemporaryConfig(
                    $this->toAbsolutePath($configPath, $projectRoot),
                    $targetPaths,
                    $excludePaths,
                );
            }

            $command = [
                $this->projectEnv->getVendorBinPath() . '/phpstan',
                'analyse',
                '--configuration=' . ($temporaryConfigPath ?? $configPath),
            ];

            $level = $this->resolveLevel($request, $toolConfig);
            if ($level !== null) {
                $command[] = '--level=' . $level;
            }

            if ($memoryLimit !== null) {
                $command[] = '--memory-limit=' . $memoryLimit;
            }

            // For single path, pass it directly on the command line
            if ($temporaryConfigPath === null && \count($targetPaths) === 1) {
                $command[] = $targetPaths[0];
            }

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
     * Resolve an explicitly set memory limit: the command line option takes
     * precedence over tools.phpstan.memory_limit. Without either, the caller
     * calculates the limit if a MemoryOptimizer is available.
     *
     * @param array<string, mixed> $toolConfig
     */
    private function resolveExplicitMemoryLimit(ToolRunRequest $request, array $toolConfig): ?string
    {
        $explicit = $request->toolOptions[self::OPTION_MEMORY_LIMIT] ?? $toolConfig[self::CONFIG_MEMORY_LIMIT] ?? null;

        return $explicit !== null ? (string) $explicit : null;
    }

    /**
     * Paths the memory estimate is based on: the paths qt passes to PHPStan,
     * or, if it passes none, the paths PHPStan takes from its configuration.
     *
     * @param list<string> $targetPaths
     *
     * @return list<string>
     */
    private function resolveEstimationPaths(array $targetPaths, string $configPath, string $projectRoot): array
    {
        if ($targetPaths !== []) {
            return $targetPaths;
        }

        return $this->readConfiguredPaths($configPath, $projectRoot);
    }

    /**
     * Read parameters.paths as PHPStan resolves them, including includes and
     * placeholders such as %currentWorkingDirectory%. Returns an empty list if
     * the parameters cannot be read.
     *
     * @return list<string>
     */
    private function readConfiguredPaths(string $configPath, string $projectRoot): array
    {
        $cacheKey = $configPath . "\0" . $projectRoot;

        return $this->configuredPaths[$cacheKey] ??= $this->dumpConfiguredPaths($configPath, $projectRoot);
    }

    /**
     * @return list<string>
     */
    private function dumpConfiguredPaths(string $configPath, string $projectRoot): array
    {
        $output = $this->processExecutor->executeAndCapture(
            [
                $this->projectEnv->getVendorBinPath() . '/phpstan',
                'dump-parameters',
                '--configuration=' . $configPath,
                '--json',
            ],
            $projectRoot,
            $_SERVER,
        );
        if ($output === null) {
            return [];
        }

        $parameters = json_decode($output, true);
        if (!\is_array($parameters) || !\is_array($parameters[self::PARAMETER_PATHS] ?? null)) {
            return [];
        }

        $paths = [];
        foreach ($parameters[self::PARAMETER_PATHS] as $path) {
            if (\is_string($path) && $path !== '') {
                $paths[] = $this->toAbsolutePath($path, $projectRoot);
            }
        }

        return $paths;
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
     * still discover classes in them, e.g. in vendor/. A base config with the list
     * form "excludePaths: [...]" is compatible: PHPStan normalizes it to
     * "analyseAndScan" before the included configs are merged.
     *
     * @param list<string> $paths
     * @param list<string> $excludePaths
     */
    private function createTemporaryConfig(string $baseConfigPath, array $paths, array $excludePaths): string
    {
        $content = \sprintf("includes:\n    - %s\n\nparameters:\n", $this->toNeonString($baseConfigPath));

        if ($paths !== []) {
            // "paths!" replaces the paths of the included config instead of merging with them
            $content .= "    paths!:\n" . $this->formatNeonList($paths, 8);
        }

        if ($excludePaths !== []) {
            $content .= "    excludePaths:\n        analyse:\n" . $this->formatNeonList(array_map($this->toLiteralExcludePath(...), $excludePaths), 12);
        }

        return $this->writeTemporaryFile($content);
    }

    /**
     * Write the content to a unique file with the ".neon" suffix PHPStan expects.
     * tempnam() reserves the unique name; the file is renamed instead of creating
     * a second one next to it.
     */
    private function writeTemporaryFile(string $content): string
    {
        $reservedFile = tempnam(sys_get_temp_dir(), self::TEMPORARY_FILE_PREFIX);
        if ($reservedFile === false) {
            throw new FileSystemException('Could not create a temporary PHPStan configuration in ' . sys_get_temp_dir(), FileSystemException::ERROR_FILE_NOT_WRITABLE);
        }

        $temporaryFile = $reservedFile . self::TEMPORARY_FILE_SUFFIX;
        if (!rename($reservedFile, $temporaryFile) || file_put_contents($temporaryFile, $content) === false) {
            @unlink($reservedFile);
            @unlink($temporaryFile);

            throw new FileSystemException('Could not write the temporary PHPStan configuration ' . $temporaryFile, FileSystemException::ERROR_FILE_NOT_WRITABLE, filePath: $temporaryFile);
        }

        return $temporaryFile;
    }

    /**
     * @param list<string> $entries
     */
    private function formatNeonList(array $entries, int $indentation): string
    {
        $prefix = str_repeat(' ', $indentation) . '- ';

        return implode('', array_map(fn (string $entry): string => $prefix . $this->toNeonString($entry) . "\n", $entries));
    }

    /**
     * Quote a path as a NEON string: single quotes keep characters such as " #",
     * "[" or ":" as part of the path, and "%%" stops PHPStan from reading
     * "%name%" as a parameter.
     */
    /**
     * PHPStan reads an exclude path with "*", "?", "[" or "]" as fnmatch pattern and
     * turns backslashes into "/", so these characters are written as bracket
     * expressions that match them literally. A pattern that matches a directory
     * also excludes the files in it.
     */
    private function toLiteralExcludePath(string $path): string
    {
        if (preg_match('~[*?[\]]~', $path) !== 1) {
            return $path;
        }

        return strtr($path, self::FNMATCH_LITERALS);
    }

    private function toNeonString(string $value): string
    {
        return "'" . str_replace(["'", '%'], ["''", '%%'], $value) . "'";
    }
}
