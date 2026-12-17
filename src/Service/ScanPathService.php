<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Service;

use Cpsit\QualityTools\Configuration\ConfigurationInterface;
use Cpsit\QualityTools\Configuration\ConfigurationLoaderInterface;
use Cpsit\QualityTools\Configuration\DeprecatedPathOptions;
use Cpsit\QualityTools\Exception\ConfigurationException;
use Cpsit\QualityTools\Messaging\Message;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunRequest;

/**
 * Scan paths of a tool run, shared by the tool runners.
 *
 * Paths configured by the user that resolve to nothing stop the run. Without
 * this check the runners fall back to the project root or to the paths of the
 * tool's own configuration, which analyses something else than configured.
 * The default scan paths are exempt: a project without packages/ keeps working
 * without configuration (see ADR-0008).
 *
 * Configured path settings that are ignored are reported as warnings: glob
 * patterns that match nothing, and deprecated path options without effect.
 */
final readonly class ScanPathService
{
    private const string NO_PATH_MESSAGE = 'None of the configured scan paths for %s exists: %s. '
        . 'Check paths.scan in .quality-tools.yaml or pass --path.';

    private const string UNMATCHED_PATTERN_MESSAGE = 'Scan path pattern "%s" matches no file or directory and is ignored.';

    public function __construct(
        private ConfigurationLoaderInterface $configLoader,
    ) {
    }

    /**
     * The path given with --path, or the resolved scan paths of the tool.
     * An empty list means that the default scan paths do not exist.
     *
     * @throws ConfigurationException if configured scan paths resolve to nothing
     *
     * @return list<string>
     */
    public function resolveTargetPaths(ToolRunRequest $request, string $projectRoot): array
    {
        if ($request->pathOverride !== null) {
            return [$request->pathOverride];
        }

        $configuration = $this->configLoader->load($projectRoot);
        $tool = $request->toolName;

        $paths = $configuration->getResolvedPathsForTool($tool);
        if ($paths !== []) {
            return $paths;
        }

        $configuredEntries = $configuration->getToolPaths($tool);
        if ($configuredEntries === []) {
            $scanPaths = $configuration->getScanPaths();
            $configuredEntries = $this->isDefault($scanPaths) ? [] : $scanPaths;
        }

        if ($configuredEntries === []) {
            return [];
        }

        throw new ConfigurationException(\sprintf(self::NO_PATH_MESSAGE, $tool, implode(', ', array_map(static fn (string $entry): string => '"' . $entry . '"', $configuredEntries))));
    }

    /**
     * @return list<Message>
     */
    public function collectWarnings(ToolRunRequest $request, string $projectRoot): array
    {
        $configuration = $this->configLoader->load($projectRoot);

        $warnings = array_map(
            static fn (string $message): Message => Message::warning($message),
            DeprecatedPathOptions::findMessages($configuration->toArray()),
        );

        // Paths given with --path replace the configured scan paths
        if ($request->pathOverride !== null) {
            return $warnings;
        }

        foreach ($configuration->getUnmatchedPathPatternsForTool($request->toolName) as $pattern) {
            $warnings[] = Message::warning(
                \sprintf(self::UNMATCHED_PATTERN_MESSAGE, $pattern),
                ['pattern' => $pattern, 'tool' => $request->toolName],
            );
        }

        return $warnings;
    }

    /**
     * Whether the entries are the default scan paths, ignoring order, a
     * leading "./" and a trailing "/".
     *
     * @param list<string> $entries
     */
    private function isDefault(array $entries): bool
    {
        return $this->normalize($entries) === $this->normalize(ConfigurationInterface::DEFAULT_SCAN_PATHS);
    }

    /**
     * @param list<string> $entries
     *
     * @return list<string>
     */
    private function normalize(array $entries): array
    {
        $normalized = array_map(
            static fn (string $entry): string => rtrim((string) preg_replace('#^(\./)+#', '', $entry), '/'),
            $entries,
        );
        $normalized = array_values(array_unique($normalized));
        sort($normalized);

        return $normalized;
    }
}
