<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tests\Unit\Tool\Runner;

use Cpsit\QualityTools\Configuration\ConfigurationInterface;
use Cpsit\QualityTools\Exception\ConfigurationException;
use Cpsit\QualityTools\Tool\Runner\ScanPathGuard;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ScanPathGuard::class)]
final class ScanPathGuardTest extends TestCase
{
    #[Test]
    public function returnsResolvedPaths(): void
    {
        $configuration = $this->createConfiguration(['/project/packages'], [], ['packages/']);

        self::assertSame(['/project/packages'], ScanPathGuard::resolvePaths($configuration, 'rector'));
    }

    #[Test]
    public function returnsEmptyListWhenDefaultScanPathsDoNotExist(): void
    {
        $configuration = $this->createConfiguration([], [], ConfigurationInterface::DEFAULT_SCAN_PATHS);

        self::assertSame([], ScanPathGuard::resolvePaths($configuration, 'rector'));
    }

    #[Test]
    public function treatsDefaultScanPathsInOtherSpellingAsDefault(): void
    {
        $configuration = $this->createConfiguration([], [], ['./config/system', 'packages']);

        self::assertSame([], ScanPathGuard::resolvePaths($configuration, 'rector'));
    }

    #[Test]
    public function returnsEmptyListWhenNoScanPathsAreConfigured(): void
    {
        $configuration = $this->createConfiguration([], [], []);

        self::assertSame([], ScanPathGuard::resolvePaths($configuration, 'rector'));
    }

    #[Test]
    public function failsWhenConfiguredGlobalScanPathsResolveToNothing(): void
    {
        $configuration = $this->createConfiguration([], [], ['src/', 'missing/*/']);

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('None of the configured scan paths for rector exists: "src/", "missing/*/"');

        ScanPathGuard::resolvePaths($configuration, 'rector');
    }

    #[Test]
    public function failsWhenToolLevelScanPathsResolveToNothing(): void
    {
        $configuration = $this->createConfiguration([], ['missing/'], ConfigurationInterface::DEFAULT_SCAN_PATHS);

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('None of the configured scan paths for phpstan exists: "missing/"');

        ScanPathGuard::resolvePaths($configuration, 'phpstan');
    }

    /**
     * @param list<string> $resolvedPaths
     * @param list<string> $toolPaths
     * @param list<string> $scanPaths
     */
    private function createConfiguration(array $resolvedPaths, array $toolPaths, array $scanPaths): ConfigurationInterface
    {
        $configuration = $this->createMock(ConfigurationInterface::class);
        $configuration->method('getResolvedPathsForTool')->willReturn($resolvedPaths);
        $configuration->method('getToolPaths')->willReturn($toolPaths);
        $configuration->method('getScanPaths')->willReturn($scanPaths);

        return $configuration;
    }
}
