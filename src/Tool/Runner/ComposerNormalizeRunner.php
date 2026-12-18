<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tool\Runner;

use Cpsit\QualityTools\Configuration\ConfigurationLoaderInterface;
use Cpsit\QualityTools\Messaging\Message;
use Cpsit\QualityTools\Messaging\OutputCollectorInterface;
use Cpsit\QualityTools\Service\ProcessExecutor;
use Cpsit\QualityTools\Service\ProjectEnvironment;
use Cpsit\QualityTools\Service\ScanPathService;
use Cpsit\QualityTools\Tool\ExcludePaths;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunDescription;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunRequest;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunResult;
use Cpsit\QualityTools\Tool\ToolName;

final readonly class ComposerNormalizeRunner implements ToolRunnerInterface
{
    private const string COMPOSER_JSON = 'composer.json';

    /** Directories that never contain project-owned composer.json files */
    private const array SKIPPED_DIRECTORIES = ['vendor', 'node_modules'];

    private ScanPathService $scanPathService;

    public function __construct(
        private ProcessExecutor $processExecutor,
        private ProjectEnvironment $projectEnv,
        private ConfigurationLoaderInterface $configLoader,
        ?ScanPathService $scanPathService = null,
    ) {
        $this->scanPathService = $scanPathService ?? new ScanPathService($configLoader);
    }

    public function supportedTools(): array
    {
        return [ToolName::ComposerNormalize->value];
    }

    public function describe(ToolRunRequest $request): ToolRunDescription
    {
        $projectRoot = $this->projectEnv->getProjectRoot();
        $targetPaths = $this->resolveTargetPaths($request, $projectRoot);

        return new ToolRunDescription(
            toolName: ToolName::ComposerNormalize->value,
            configPath: '',
            targetPaths: $targetPaths,
            metrics: null,
            memoryLimit: null,
            warnings: $this->scanPathService->collectWarnings($request, $projectRoot),
        );
    }

    public function run(ToolRunRequest $request, OutputCollectorInterface $collector): ToolRunResult
    {
        $projectRoot = $this->projectEnv->getProjectRoot();
        $targetPaths = $this->resolveTargetPaths($request, $projectRoot);
        $composerExecutable = $this->resolveComposerExecutable();

        $totalExitCode = 0;
        $foundFiles = 0;

        /** @var list<Message> $messages */
        $messages = [];

        $excludePaths = $this->configLoader->load($projectRoot)
            ->getResolvedExcludePathsForTool(ToolName::ComposerNormalize->value, $targetPaths);
        $unreadableDirectories = [];
        $composerJsonFiles = $this->findComposerJsonFiles($request, $projectRoot, $targetPaths, $excludePaths, $unreadableDirectories);
        foreach ($unreadableDirectories as $directory) {
            $messages[] = Message::warning(\sprintf('Skipped unreadable directory: %s', $directory));
        }

        foreach ($composerJsonFiles as $composerJsonPath) {
            ++$foundFiles;

            $command = [$composerExecutable, 'normalize'];

            if ($request->dryRun) {
                $command[] = '--dry-run';
                $command[] = '--diff';
            }

            $command[] = $composerJsonPath;

            $collector->write(\sprintf('Checking composer.json: %s', $composerJsonPath));

            $exitCode = $this->processExecutor->executeWithCollector(
                $command,
                $projectRoot,
                $_SERVER,
                $collector,
                ProcessExecutor::timeoutFor($request->dryRun),
            );

            if ($exitCode !== 0) {
                $totalExitCode = $exitCode;
            }
        }

        if ($foundFiles === 0) {
            $messages[] = Message::warning('No composer.json files found in configured paths.');

            return new ToolRunResult(1, $messages);
        }

        return new ToolRunResult($totalExitCode, $messages);
    }

    /**
     * @return list<string>
     */
    private function resolveTargetPaths(ToolRunRequest $request, string $projectRoot): array
    {
        return $this->scanPathService->resolveTargetPaths($request, $projectRoot);
    }

    /**
     * Collect the composer.json files to check.
     *
     * Every composer.json below the search paths is found recursively, except in
     * excluded and unreadable directories. Without --path and without tool-specific
     * paths, the project's own composer.json is checked as well, since the default
     * scan paths do not contain it.
     *
     * @param list<string> $searchPaths
     * @param list<string> $excludePaths          Absolute paths (see ADR-0007)
     * @param list<string> $unreadableDirectories Receives the skipped unreadable directories
     *
     * @return list<string>
     */
    private function findComposerJsonFiles(
        ToolRunRequest $request,
        string $projectRoot,
        array $searchPaths,
        array $excludePaths,
        array &$unreadableDirectories,
    ): array {
        $files = [];

        if ($request->pathOverride === null
            && $this->configLoader->load($projectRoot)->getToolPaths(ToolName::ComposerNormalize->value) === []
            && is_file($projectRoot . '/' . self::COMPOSER_JSON)
        ) {
            $files[] = $projectRoot . '/' . self::COMPOSER_JSON;
        }

        foreach ($searchPaths as $searchPath) {
            array_push($files, ...$this->findBelow($searchPath, $excludePaths, $unreadableDirectories));
        }

        $unique = [];
        foreach ($files as $file) {
            $unique[realpath($file) ?: $file] ??= $file;
        }

        return array_values($unique);
    }

    /**
     * @param list<string> $excludePaths
     * @param list<string> $unreadableDirectories
     *
     * @return list<string>
     */
    private function findBelow(string $path, array $excludePaths, array &$unreadableDirectories): array
    {
        if ($this->isExcluded($path, $excludePaths)) {
            return [];
        }

        if (is_file($path)) {
            return basename($path) === self::COMPOSER_JSON ? [$path] : [];
        }

        if (!is_dir($path)) {
            return [];
        }

        if (!$this->isTraversable($path)) {
            $unreadableDirectories[] = $path;

            return [];
        }

        $directories = new \RecursiveCallbackFilterIterator(
            new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
            function (\SplFileInfo $entry) use ($excludePaths, &$unreadableDirectories): bool {
                if ($this->isExcluded($entry->getPathname(), $excludePaths)) {
                    return false;
                }

                if (!$entry->isDir()) {
                    return true;
                }

                if (str_starts_with($entry->getFilename(), '.')
                    || \in_array($entry->getFilename(), self::SKIPPED_DIRECTORIES, true)
                ) {
                    return false;
                }

                if (!$this->isTraversable($entry->getPathname())) {
                    $unreadableDirectories[] = $entry->getPathname();

                    return false;
                }

                return true;
            },
        );

        $files = [];
        /** @var \SplFileInfo $entry */
        foreach (new \RecursiveIteratorIterator($directories) as $entry) {
            if ($entry->getFilename() === self::COMPOSER_JSON) {
                $files[] = $entry->getPathname();
            }
        }

        sort($files);

        return $files;
    }

    /**
     * Exclude paths are resolved without symlinks, so the path is compared the same way.
     *
     * @param list<string> $excludePaths
     */
    private function isExcluded(string $path, array $excludePaths): bool
    {
        if ($excludePaths === []) {
            return false;
        }

        return ExcludePaths::matches(realpath($path) ?: $path, $excludePaths);
    }

    /**
     * A directory can be listed only if it is readable and executable.
     */
    private function isTraversable(string $directory): bool
    {
        return is_readable($directory) && is_executable($directory);
    }

    /**
     * Resolve the composer executable path.
     *
     * Prefers vendor/bin/composer if it exists and is functional,
     * falls back to system composer.
     */
    private function resolveComposerExecutable(): string
    {
        try {
            $vendorComposer = $this->projectEnv->getVendorBinPath() . '/composer';
            if (is_file($vendorComposer) && is_executable($vendorComposer) && $this->isComposerWrapperFunctional($vendorComposer)) {
                return $vendorComposer;
            }
        } catch (\Throwable) {
            // Fall through to system composer
        }

        return 'composer';
    }

    /**
     * Check whether the vendor/bin/composer wrapper can actually run.
     *
     * Composer generates a wrapper that hardcodes the path to composer.phar.
     * In CI where build and test run in separate containers, this path may not exist.
     */
    private function isComposerWrapperFunctional(string $wrapperPath): bool
    {
        $content = @file_get_contents($wrapperPath);
        if ($content === false) {
            return false;
        }

        if (preg_match('#([\'"]?)(/[^\'"\s]+composer\.phar)\1#', $content, $matches)) {
            return file_exists($matches[2]);
        }

        return true;
    }
}
