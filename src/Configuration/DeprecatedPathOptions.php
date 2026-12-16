<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Configuration;

/**
 * Finds path options that are accepted by the schema but have no effect.
 *
 * paths.additional, paths.exclude_patterns, paths.tool_overrides and
 * tools.<tool>.paths.additional were documented, but never read by any tool
 * runner. They stay in the schema until 15.0, so that existing configuration
 * files keep validating, and are reported with the option to use instead.
 */
final class DeprecatedPathOptions
{
    private const string MESSAGE = 'Option "%s" has no effect and is deprecated, use "%s" instead. It will be removed in 15.0.';

    /**
     * Deprecated keys below quality-tools.paths and their replacements.
     */
    private const array GLOBAL_OPTIONS = [
        'additional' => 'paths.scan',
        'exclude_patterns' => 'paths.exclude',
        'tool_overrides' => 'tools.<tool>.paths',
    ];

    private const string TOOL_OPTION = 'additional';

    /**
     * @param array<string, mixed> $data Configuration data with the quality-tools root key
     *
     * @return list<string> One message per deprecated option that is set
     */
    public static function findMessages(array $data): array
    {
        $qualityTools = \is_array($data['quality-tools'] ?? null) ? $data['quality-tools'] : [];
        $messages = [];

        $paths = \is_array($qualityTools['paths'] ?? null) ? $qualityTools['paths'] : [];
        foreach (self::GLOBAL_OPTIONS as $option => $replacement) {
            if (\array_key_exists($option, $paths)) {
                $messages[] = \sprintf(self::MESSAGE, 'paths.' . $option, $replacement);
            }
        }

        $tools = \is_array($qualityTools['tools'] ?? null) ? $qualityTools['tools'] : [];
        foreach ($tools as $tool => $toolConfig) {
            if (\is_array($toolConfig['paths'] ?? null) && \array_key_exists(self::TOOL_OPTION, $toolConfig['paths'])) {
                $messages[] = \sprintf(
                    self::MESSAGE,
                    \sprintf('tools.%s.paths.%s', $tool, self::TOOL_OPTION),
                    \sprintf('tools.%s.paths.scan', $tool),
                );
            }
        }

        return $messages;
    }
}
