<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tool\Runner;

use Cpsit\QualityTools\Configuration\ConfigurationLoaderInterface;
use Cpsit\QualityTools\Messaging\Message;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunRequest;

/**
 * Builds warnings for configured scan path entries that are dropped.
 *
 * A glob pattern that matches no file or directory is ignored when the
 * paths are resolved. The warning names the pattern, so that the user
 * notices it instead of silently analysing fewer paths.
 */
final class ScanPathWarnings
{
    private const string UNMATCHED_PATTERN_MESSAGE = 'Scan path pattern "%s" matches no file or directory and is ignored.';

    /**
     * @return list<Message>
     */
    public static function collect(
        ConfigurationLoaderInterface $configLoader,
        string $projectRoot,
        ToolRunRequest $request,
    ): array {
        // Paths given with --path replace the configured scan paths
        if ($request->pathOverride !== null) {
            return [];
        }

        $patterns = $configLoader->load($projectRoot)->getUnmatchedPathPatternsForTool($request->toolName);

        return array_map(
            static fn (string $pattern): Message => Message::warning(
                \sprintf(self::UNMATCHED_PATTERN_MESSAGE, $pattern),
                ['pattern' => $pattern, 'tool' => $request->toolName],
            ),
            $patterns,
        );
    }
}
