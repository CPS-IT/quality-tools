<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Utility;

/**
 * Glob pattern handling shared by scan and exclude entries (see ADR-0007, ADR-0008).
 *
 * Entries are expanded with glob(): "*" and "?" do not cross "/", and braces
 * ("packages/{a,b}") are expanded where the system supports GLOB_BRACE.
 */
final class GlobPattern
{
    /** Characters that make an entry a pattern */
    private const string PATTERN_CHARACTERS = '*?[{';

    /** Characters with a special meaning in glob() patterns, including GLOB_BRACE */
    private const string META_CHARACTERS = '\\*?[]{}';

    public static function isPattern(string $entry): bool
    {
        return strpbrk($entry, self::PATTERN_CHARACTERS) !== false;
    }

    /**
     * Escape glob characters in a literal path, e.g. a project root that is
     * prefixed to a configured pattern.
     *
     * glob() treats a backslash as escape character on systems with "/" as
     * directory separator only; elsewhere the path is returned unchanged.
     */
    public static function escape(string $path): string
    {
        if (DIRECTORY_SEPARATOR !== '/') {
            return $path;
        }

        return addcslashes($path, self::META_CHARACTERS);
    }

    /**
     * Expand an absolute pattern to the existing paths it matches.
     *
     * @return list<string>
     */
    public static function expand(string $absolutePattern): array
    {
        $matches = glob($absolutePattern, \defined('GLOB_BRACE') ? GLOB_BRACE : 0);

        return $matches === false ? [] : $matches;
    }
}
