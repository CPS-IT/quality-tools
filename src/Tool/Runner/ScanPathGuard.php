<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tool\Runner;

use Cpsit\QualityTools\Configuration\ConfigurationInterface;
use Cpsit\QualityTools\Exception\ConfigurationException;

/**
 * Resolves the scan paths of a tool and stops the run if paths configured
 * by the user resolve to nothing.
 *
 * Without this check the runners fall back to the project root or to the
 * paths of the tool's own configuration, which analyses something else than
 * configured. The default scan paths are exempt: a project without
 * packages/ keeps working without configuration (see ADR-0008).
 */
final class ScanPathGuard
{
    private const string NO_PATH_MESSAGE = 'None of the configured scan paths for %s exists: %s. '
        . 'Check paths.scan in .quality-tools.yaml or pass --path.';

    /**
     * @throws ConfigurationException if configured scan paths resolve to nothing
     *
     * @return list<string>
     */
    public static function resolvePaths(ConfigurationInterface $configuration, string $tool): array
    {
        $paths = $configuration->getResolvedPathsForTool($tool);
        if ($paths !== []) {
            return $paths;
        }

        $configuredEntries = $configuration->getToolPaths($tool);
        if ($configuredEntries === []) {
            $scanPaths = $configuration->getScanPaths();
            $configuredEntries = $scanPaths === ConfigurationInterface::DEFAULT_SCAN_PATHS ? [] : $scanPaths;
        }

        if ($configuredEntries === []) {
            return [];
        }

        throw new ConfigurationException(\sprintf(self::NO_PATH_MESSAGE, $tool, implode(', ', array_map(static fn (string $entry): string => '"' . $entry . '"', $configuredEntries))));
    }
}
