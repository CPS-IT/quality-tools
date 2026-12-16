<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tool\Runner;

use Cpsit\QualityTools\Configuration\ConfigurationLoaderInterface;
use Cpsit\QualityTools\Configuration\DeprecatedPathOptions;
use Cpsit\QualityTools\Messaging\Message;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunRequest;

/**
 * Builds warnings for configured path settings that are ignored.
 *
 * A glob pattern that matches no file or directory is ignored when the
 * paths are resolved. The warning names the pattern, so that the user
 * notices it instead of silently analysing fewer paths. Deprecated path
 * options that have no effect are reported as well.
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
        $configuration = $configLoader->load($projectRoot);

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
}
