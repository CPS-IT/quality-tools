<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tool;

use Cpsit\QualityTools\Configuration\ConfigurationInterface;

/**
 * Exclude paths resolved by qt: absolute paths of existing files and directories.
 * Glob entries of the configuration are already expanded (see ADR-0007).
 *
 * The runners pass them to the tool processes in an environment variable; the
 * shipped Rector, Fractor and PHP CS Fixer configurations read them from there
 * (see ADR-0007). Custom tool configurations can do the same. It reads
 * $_SERVER directly, because it runs inside the tool process (see ADR-0012).
 */
final class ExcludePaths
{
    public const string ENVIRONMENT_VARIABLE = 'QT_EXCLUDE_PATHS';

    /**
     * @param list<string> $excludePaths
     */
    public static function toEnvironmentValue(array $excludePaths): string
    {
        return json_encode(array_values($excludePaths), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }

    /**
     * The environment value with the resolved exclude paths of a tool.
     *
     * @param list<string> $targetPaths Absolute paths the tool is run on
     */
    public static function environmentValueForTool(ConfigurationInterface $configuration, string $tool, array $targetPaths): string
    {
        return self::toEnvironmentValue($configuration->getResolvedExcludePathsForTool($tool, $targetPaths));
    }

    /**
     * Whether the environment variable is set, i.e. the tool is run by qt.
     */
    public static function isProvided(): bool
    {
        return \is_string($_SERVER[self::ENVIRONMENT_VARIABLE] ?? null);
    }

    /**
     * @return list<string> Empty when the variable is missing or invalid
     */
    public static function fromEnvironment(): array
    {
        $value = $_SERVER[self::ENVIRONMENT_VARIABLE] ?? null;
        if (!\is_string($value)) {
            return [];
        }

        $decoded = json_decode($value, true);
        if (!\is_array($decoded)) {
            return [];
        }

        return array_values(array_filter($decoded, static fn (mixed $path): bool => \is_string($path) && $path !== ''));
    }

    /**
     * Whether a file or directory path lies in one of the exclude paths.
     *
     * @param list<string> $excludePaths
     */
    public static function matches(string $path, array $excludePaths): bool
    {
        foreach ($excludePaths as $excludePath) {
            $excludePath = rtrim($excludePath, '/');
            if ($path === $excludePath || str_starts_with($path, $excludePath . '/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Replace directories that contain an excluded path by their children, minus the
     * excluded ones, for tools that cannot exclude directories (TypoScript Lint matches
     * its "excludePatterns" against file names only). Files are only kept at a split
     * level if they match one of the file patterns (all files if none are given).
     *
     * @param list<string> $paths        Absolute directories or files
     * @param list<string> $excludePaths Absolute paths
     * @param list<string> $filePatterns fnmatch patterns for file names
     *
     * @return list<string>
     */
    public static function splitAround(array $paths, array $excludePaths, array $filePatterns): array
    {
        $excluded = array_map(static fn (string $excludePath): string => rtrim($excludePath, '/'), $excludePaths);

        $result = [];
        foreach ($paths as $path) {
            $result = [...$result, ...self::split(rtrim($path, '/'), $excluded, $filePatterns)];
        }

        return $result;
    }

    /**
     * @param list<string> $excluded
     * @param list<string> $filePatterns
     *
     * @return list<string>
     */
    private static function split(string $path, array $excluded, array $filePatterns): array
    {
        if (self::matches($path, $excluded)) {
            return [];
        }

        $containsExcluded = array_filter(
            $excluded,
            static fn (string $excludedPath): bool => str_starts_with($excludedPath, $path . '/'),
        );
        if ($containsExcluded === [] || !is_dir($path)) {
            return [$path];
        }

        $result = [];
        foreach (scandir($path) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $child = $path . '/' . $entry;
            if (is_dir($child)) {
                $result = [...$result, ...self::split($child, $excluded, $filePatterns)];
            } elseif (!self::matches($child, $excluded) && self::matchesFileName($entry, $filePatterns)) {
                $result[] = $child;
            }
        }

        return $result;
    }

    /**
     * @param list<string> $filePatterns
     */
    private static function matchesFileName(string $fileName, array $filePatterns): bool
    {
        if ($filePatterns === []) {
            return true;
        }

        foreach ($filePatterns as $pattern) {
            if (fnmatch($pattern, $fileName)) {
                return true;
            }
        }

        return false;
    }
}
