<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Service;

use Cpsit\QualityTools\Exception\VendorDirectoryNotFoundException;
use Cpsit\QualityTools\Utility\PathScanner;
use Cpsit\QualityTools\Utility\VendorDirectoryDetector;

/**
 * Service for extracting path scanning and resolution logic.
 *
 * Eliminates duplication between SimpleConfiguration and EnhancedConfiguration
 * by centralizing path resolution logic (Step 4.1 of Issue 019).
 */
final class PathResolutionService
{
    private const string VENDOR_PREFIX_ENTRY = 'vendor';

    private ?string $vendorPath = null;
    private ?PathScanner $pathScanner = null;

    public function __construct(
        private readonly FilesystemService $filesystemService,
        private readonly VendorDirectoryDetector $vendorDetector,
    ) {
    }

    /**
     * Get scan paths from configuration data.
     */
    public function getScanPaths(array $data): array
    {
        $qualityTools = $data['quality-tools'] ?? [];
        $pathsConfig = $qualityTools['paths'] ?? [];
        $scanPaths = $pathsConfig['scan'] ?? ['packages/', 'config/system/'];

        return array_map($this->normalizePath(...), $scanPaths);
    }

    /**
     * Get exclude paths from configuration data.
     */
    public function getExcludePaths(array $data): array
    {
        $qualityTools = $data['quality-tools'] ?? [];
        $pathsConfig = $qualityTools['paths'] ?? [];
        $excludePaths = $pathsConfig['exclude'] ?? ['var/', 'vendor/', 'public/', '_assets/', 'fileadmin/', 'typo3/', 'Tests/', 'tests/', 'typo3conf/'];

        return array_map($this->normalizePath(...), $excludePaths);
    }

    /**
     * Get resolved paths for a specific tool.
     */
    public function getResolvedPathsForTool(array $data, string $tool, string $projectRoot): array
    {
        // Resolve relative to the project root, so that tools and temporary
        // configuration files receive absolute paths
        return $this->getPathScanner($projectRoot)->resolvePaths($this->getScanPathsForTool($data, $tool));
    }

    /**
     * Get the configured glob patterns of a tool that match no existing path.
     *
     * These entries are dropped from the resolved paths.
     *
     * @return list<string>
     */
    public function getUnmatchedPathPatternsForTool(array $data, string $tool, string $projectRoot): array
    {
        return $this->getPathScanner($projectRoot)->getUnmatchedPatterns($this->getScanPathsForTool($data, $tool));
    }

    /**
     * Tool-level scan paths replace the global scan paths.
     */
    private function getScanPathsForTool(array $data, string $tool): array
    {
        $toolPaths = $this->getToolPaths($data, $tool);

        return $toolPaths !== []
            ? array_map($this->normalizePath(...), $toolPaths)
            : $this->getScanPaths($data);
    }

    /**
     * Get the exclude paths for a tool as absolute paths or absolute fnmatch patterns.
     *
     * Combines the global paths.exclude with tools.<tool>.paths.exclude. Entries are
     * relative to the project root. Literal entries are kept only if they exist; entries
     * containing glob characters are kept as patterns. An entry that contains one of the
     * given scan paths is dropped, so that an explicitly scanned path (e.g. vendor/cpsit/*)
     * is not excluded by a broader default (e.g. vendor/).
     *
     * @param list<string> $scanPaths Absolute paths the tool is run on
     *
     * @return list<string>
     */
    public function getResolvedExcludePathsForTool(array $data, string $tool, string $projectRoot, array $scanPaths): array
    {
        $toolExcludes = $data['quality-tools']['tools'][$tool]['paths']['exclude'] ?? [];
        $entries = [...$this->getExcludePaths($data), ...array_map($this->normalizePath(...), $toolExcludes)];
        $root = rtrim(realpath($projectRoot) ?: $projectRoot, '/');
        $vendorPath = $this->getRealVendorPath($projectRoot);

        $resolved = [];
        foreach ($entries as $entry) {
            $entry = rtrim($entry, '/');
            if ($entry === '') {
                continue;
            }

            $absolute = $this->toAbsoluteExcludeEntry($entry, $root, $vendorPath);

            if (strpbrk($entry, '*?[') !== false) {
                $resolved[] = $absolute;
                continue;
            }

            $realPath = realpath($absolute);
            if ($realPath !== false && !$this->containsAnyPath($realPath, $scanPaths)) {
                $resolved[] = $realPath;
            }
        }

        return array_values(array_unique($resolved));
    }

    /**
     * Entries starting with vendor/ are resolved in the detected vendor
     * directory, like the scan paths; all others relative to the project root.
     */
    private function toAbsoluteExcludeEntry(string $entry, string $root, ?string $vendorPath): string
    {
        if (str_starts_with($entry, '/')) {
            return $entry;
        }

        if ($vendorPath !== null && ($entry === self::VENDOR_PREFIX_ENTRY || str_starts_with($entry, self::VENDOR_PREFIX_ENTRY . '/'))) {
            return $vendorPath . substr($entry, \strlen(self::VENDOR_PREFIX_ENTRY));
        }

        return $root . '/' . $entry;
    }

    /**
     * The detected vendor directory without symlinks, so that it matches the
     * resolved scan paths; null if no vendor directory is found.
     */
    private function getRealVendorPath(string $projectRoot): ?string
    {
        $vendorPath = $this->getVendorPath($projectRoot);
        if ($vendorPath === null) {
            return null;
        }

        return rtrim(realpath($vendorPath) ?: $vendorPath, '/');
    }

    /**
     * @param list<string> $paths
     */
    private function containsAnyPath(string $directory, array $paths): bool
    {
        foreach ($paths as $path) {
            if ($path === $directory || str_starts_with($path, $directory . '/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get tool-specific paths from configuration data.
     */
    public function getToolPaths(array $data, string $tool): array
    {
        $qualityTools = $data['quality-tools'] ?? [];
        $toolsConfig = $qualityTools['tools'] ?? [];

        return $toolsConfig[$tool]['paths']['scan'] ?? [];
    }

    /**
     * Get vendor directory path.
     */
    public function getVendorPath(string $projectRoot): ?string
    {
        if ($this->vendorPath === null) {
            try {
                $this->vendorPath = $this->vendorDetector->detectVendorPath($projectRoot);
            } catch (VendorDirectoryNotFoundException) {
                // Return null if detection fails - calling code can handle this
                return null;
            }
        }

        return $this->vendorPath;
    }

    /**
     * Get vendor bin directory path.
     */
    public function getVendorBinPath(string $projectRoot): ?string
    {
        $vendorPath = $this->getVendorPath($projectRoot);

        return $vendorPath !== null ? $vendorPath . '/bin' : null;
    }

    /**
     * Get all paths configuration as a structured array.
     */
    public function getPathsConfig(array $data): array
    {
        $qualityTools = $data['quality-tools'] ?? [];

        return $qualityTools['paths'] ?? [];
    }

    /**
     * Clear cached vendor path (used when project root changes).
     */
    public function clearVendorPathCache(): void
    {
        $this->vendorPath = null;
    }

    /**
     * Clear cached path scanner (used when project root changes).
     */
    public function clearPathScannerCache(): void
    {
        $this->pathScanner = null;
    }

    /**
     * Clear all cached data.
     */
    public function clearAllCaches(): void
    {
        $this->clearVendorPathCache();
        $this->clearPathScannerCache();
    }

    /**
     * Get or create path scanner instance.
     */
    private function getPathScanner(string $projectRoot): PathScanner
    {
        if ($this->pathScanner === null) {
            $this->pathScanner = new PathScanner($projectRoot);
            // Lets vendor namespace entries (cpsit/*) and entries starting with
            // vendor/ resolve in the vendor directory composer actually uses
            $this->pathScanner->setVendorPath($this->getRealVendorPath($projectRoot));
        }

        return $this->pathScanner;
    }

    /**
     * Discovers tool configuration files in standard locations with security validation.
     *
     * @param string $toolName    Tool name to discover configuration for
     * @param string $projectRoot Project root directory
     *
     * @return ?string Discovered configuration file path or null if not found
     */
    public function discoverSecureToolConfiguration(string $toolName, string $projectRoot): ?string
    {
        $candidates = $this->getConfigurationCandidates($toolName, $projectRoot);

        foreach ($candidates as $candidate) {
            if (
                $this->filesystemService->fileExists($candidate)
                && $this->filesystemService->isReadable($candidate)
            ) {
                try {
                    return $this->filesystemService->validateConfigurationPath($candidate, $projectRoot, $toolName);
                } catch (\RuntimeException) {
                    continue;
                }
            }
        }

        return null;
    }

    /**
     * Get configuration file candidates for a tool.
     *
     * @param string $toolName    Tool name
     * @param string $projectRoot Project root directory
     *
     * @return array List of candidate paths
     */
    private function getConfigurationCandidates(string $toolName, string $projectRoot): array
    {
        $extensions = match ($toolName) {
            'rector', 'fractor', 'php-cs-fixer' => ['php'],
            'phpstan' => ['neon', 'neon.dist'],
            'typoscript-lint' => ['yml', 'yaml'],
            default => ['php'],
        };

        $candidates = [];

        foreach ($extensions as $extension) {
            $candidates[] = $projectRoot . DIRECTORY_SEPARATOR . $toolName . '.' . $extension;
            $candidates[] = $projectRoot . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . $toolName . '.' . $extension;
        }

        return $candidates;
    }

    /**
     * Normalize path by removing ./ prefix and ensuring consistent format.
     */
    private function normalizePath(string $path): string
    {
        // Remove leading "./"
        $path = preg_replace('#^\./+#', '', $path);

        return $path;
    }
}
