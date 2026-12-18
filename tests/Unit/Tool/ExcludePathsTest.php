<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tests\Unit\Tool;

use Cpsit\QualityTools\Configuration\ConfigurationInterface;
use Cpsit\QualityTools\Tests\Unit\TestHelper;
use Cpsit\QualityTools\Tool\ExcludePaths;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ExcludePaths::class)]
final class ExcludePathsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The variable may be set in the environment that runs the tests
        unset($_SERVER[ExcludePaths::ENVIRONMENT_VARIABLE]);
    }

    protected function tearDown(): void
    {
        unset($_SERVER[ExcludePaths::ENVIRONMENT_VARIABLE]);

        parent::tearDown();
    }

    #[Test]
    public function environmentValueRoundTrips(): void
    {
        $paths = ['/project/packages/legacy', '/project/packages/a/Tests'];

        $_SERVER[ExcludePaths::ENVIRONMENT_VARIABLE] = ExcludePaths::toEnvironmentValue($paths);

        self::assertTrue(ExcludePaths::isProvided());
        self::assertSame($paths, ExcludePaths::fromEnvironment());
    }

    #[Test]
    public function environmentValueForToolUsesResolvedExcludePathsOfTool(): void
    {
        $configuration = $this->createMock(ConfigurationInterface::class);
        $configuration->expects(self::once())
            ->method('getResolvedExcludePathsForTool')
            ->with('rector', ['/project/packages'])
            ->willReturn(['/project/packages/a/Tests']);

        self::assertSame(
            '["/project/packages/a/Tests"]',
            ExcludePaths::environmentValueForTool($configuration, 'rector', ['/project/packages']),
        );
    }

    #[Test]
    public function fromEnvironmentReturnsEmptyListWithoutVariable(): void
    {
        self::assertFalse(ExcludePaths::isProvided());
        self::assertSame([], ExcludePaths::fromEnvironment());
    }

    #[Test]
    public function fromEnvironmentIgnoresInvalidValue(): void
    {
        $_SERVER[ExcludePaths::ENVIRONMENT_VARIABLE] = '{not json';

        self::assertSame([], ExcludePaths::fromEnvironment());
    }

    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function pathProvider(): array
    {
        return [
            'excluded directory itself' => ['/project/packages/legacy', true],
            'file below excluded directory' => ['/project/packages/legacy/Classes/A.php', true],
            'sibling with same prefix' => ['/project/packages/legacy2/A.php', false],
            'file below second exclude path' => ['/project/packages/a/Tests/Unit/ATest.php', true],
            'unrelated file' => ['/project/packages/a/Classes/A.php', false],
            'glob characters are literal' => ['/project/packages/b/Tests/BTest.php', false],
            'root with brackets' => ['/pro[j]ect/packages/a/A.php', true],
        ];
    }

    #[Test]
    #[DataProvider('pathProvider')]
    public function matchesChecksPathsLiterally(string $path, bool $expected): void
    {
        $excludePaths = ['/project/packages/legacy', '/project/packages/a/Tests', '/project/packages/*/Tests', '/pro[j]ect/packages/a/'];

        self::assertSame($expected, ExcludePaths::matches($path, $excludePaths));
    }

    #[Test]
    public function splitAroundReplacesDirectoriesContainingExcludedPaths(): void
    {
        $root = sys_get_temp_dir() . '/qt-split-' . uniqid('', true);
        foreach (['packages/a/Configuration', 'packages/a/Tests/Fixtures', 'packages/b/Configuration', 'packages/legacy', 'config'] as $directory) {
            mkdir($root . '/' . $directory, 0o777, true);
        }
        touch($root . '/packages/a/setup.typoscript');
        touch($root . '/packages/a/ext_emconf.php');
        $root = (string) realpath($root);

        try {
            $result = ExcludePaths::splitAround(
                [$root . '/packages', $root . '/config'],
                [$root . '/packages/legacy', $root . '/packages/a/Tests'],
                ['*.typoscript', '*.tsconfig'],
            );

            sort($result);
            self::assertSame(
                [
                    $root . '/config',
                    $root . '/packages/a/Configuration',
                    $root . '/packages/a/setup.typoscript',
                    $root . '/packages/b',
                ],
                $result,
            );
        } finally {
            TestHelper::removeDirectory($root);
        }
    }

    #[Test]
    public function splitAroundDropsExcludedPathsAndKeepsOthers(): void
    {
        self::assertSame(
            ['/nonexistent/other'],
            ExcludePaths::splitAround(['/nonexistent/legacy', '/nonexistent/other'], ['/nonexistent/legacy'], []),
        );
    }
}
