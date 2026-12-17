<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tests\Unit\Utility;

use Cpsit\QualityTools\Utility\GlobPattern;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(GlobPattern::class)]
final class GlobPatternTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function entryProvider(): array
    {
        return [
            'directory' => ['packages/', false],
            'star' => ['packages/*/Tests', true],
            'question mark' => ['packages/?', true],
            'bracket' => ['packages/[ab]', true],
            'brace' => ['packages/{a,b}', true],
        ];
    }

    #[Test]
    #[DataProvider('entryProvider')]
    public function isPatternDetectsGlobCharacters(string $entry, bool $expected): void
    {
        self::assertSame($expected, GlobPattern::isPattern($entry));
    }

    #[Test]
    public function escapedPathMatchesOnlyItself(): void
    {
        $root = sys_get_temp_dir() . '/qt-glob-[a]{b,c}*-' . uniqid('', true);
        mkdir($root . '/x', 0o777, true);
        $root = (string) realpath($root);

        try {
            self::assertSame([$root . '/x'], GlobPattern::expand(GlobPattern::escape($root) . '/*'));
        } finally {
            rmdir($root . '/x');
            rmdir($root);
        }
    }

    #[Test]
    public function expandReturnsEmptyListWithoutMatch(): void
    {
        self::assertSame([], GlobPattern::expand(sys_get_temp_dir() . '/qt-glob-missing-' . uniqid('', true) . '/*'));
    }
}
