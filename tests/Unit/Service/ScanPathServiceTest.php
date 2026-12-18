<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tests\Unit\Service;

use Cpsit\QualityTools\Configuration\ConfigurationInterface;
use Cpsit\QualityTools\Configuration\ConfigurationLoaderInterface;
use Cpsit\QualityTools\Exception\ConfigurationException;
use Cpsit\QualityTools\Messaging\MessageSeverity;
use Cpsit\QualityTools\Service\ScanPathService;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ScanPathService::class)]
final class ScanPathServiceTest extends TestCase
{
    private const string PROJECT_ROOT = '/project';

    #[Test]
    public function resolveTargetPathsReturnsResolvedPaths(): void
    {
        $service = $this->createService($this->createConfiguration('rector', ['/project/packages'], [], ['packages/']));

        self::assertSame(['/project/packages'], $service->resolveTargetPaths($this->request('rector'), self::PROJECT_ROOT));
    }

    #[Test]
    public function resolveTargetPathsReturnsPathOverrideWithoutLoadingConfiguration(): void
    {
        $configLoader = $this->createMock(ConfigurationLoaderInterface::class);
        $configLoader->expects(self::never())->method('load');
        $service = new ScanPathService($configLoader);

        $request = new ToolRunRequest('rector', dryRun: true, pathOverride: '/project/src');

        self::assertSame(['/project/src'], $service->resolveTargetPaths($request, self::PROJECT_ROOT));
    }

    #[Test]
    public function resolveTargetPathsReturnsEmptyListWhenDefaultScanPathsDoNotExist(): void
    {
        $service = $this->createService($this->createConfiguration('rector', [], [], ConfigurationInterface::DEFAULT_SCAN_PATHS));

        self::assertSame([], $service->resolveTargetPaths($this->request('rector'), self::PROJECT_ROOT));
    }

    #[Test]
    public function resolveTargetPathsTreatsDefaultScanPathsInOtherSpellingAsDefault(): void
    {
        $service = $this->createService($this->createConfiguration('rector', [], [], ['./config/system', 'packages']));

        self::assertSame([], $service->resolveTargetPaths($this->request('rector'), self::PROJECT_ROOT));
    }

    #[Test]
    public function resolveTargetPathsReturnsEmptyListWhenNoScanPathsAreConfigured(): void
    {
        $service = $this->createService($this->createConfiguration('rector', [], [], []));

        self::assertSame([], $service->resolveTargetPaths($this->request('rector'), self::PROJECT_ROOT));
    }

    #[Test]
    public function resolveTargetPathsFailsWhenConfiguredGlobalScanPathsResolveToNothing(): void
    {
        $service = $this->createService($this->createConfiguration('rector', [], [], ['src/', 'missing/*/']));

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('None of the configured scan paths for rector exists: "src/", "missing/*/"');

        $service->resolveTargetPaths($this->request('rector'), self::PROJECT_ROOT);
    }

    #[Test]
    public function resolveTargetPathsFailsWhenToolLevelScanPathsResolveToNothing(): void
    {
        $service = $this->createService($this->createConfiguration('phpstan', [], ['missing/'], ConfigurationInterface::DEFAULT_SCAN_PATHS));

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('None of the configured scan paths for phpstan exists: "missing/"');

        $service->resolveTargetPaths($this->request('phpstan'), self::PROJECT_ROOT);
    }

    #[Test]
    public function collectWarningsReturnsOneWarningPerUnmatchedPattern(): void
    {
        $configuration = $this->createMock(ConfigurationInterface::class);
        $configuration->expects(self::once())
            ->method('getUnmatchedPathPatternsForTool')
            ->with('rector')
            ->willReturn(['missing/*/', 'src/**/*.php']);

        $warnings = $this->createService($configuration)->collectWarnings($this->request('rector'), self::PROJECT_ROOT);

        self::assertCount(2, $warnings);
        self::assertSame(MessageSeverity::Warning, $warnings[0]->severity);
        self::assertSame(
            'Scan path pattern "missing/*/" matches no file or directory and is ignored.',
            $warnings[0]->text,
        );
        self::assertSame(['pattern' => 'src/**/*.php', 'tool' => 'rector'], $warnings[1]->context);
    }

    #[Test]
    public function collectWarningsReturnsNoWarningsWhenEveryPatternMatches(): void
    {
        $configuration = $this->createMock(ConfigurationInterface::class);
        $configuration->method('getUnmatchedPathPatternsForTool')->with('phpstan')->willReturn([]);

        self::assertSame([], $this->createService($configuration)->collectWarnings($this->request('phpstan'), self::PROJECT_ROOT));
    }

    #[Test]
    public function collectWarningsIgnoresConfiguredPathsWhenPathOverrideIsGiven(): void
    {
        $configuration = $this->createMock(ConfigurationInterface::class);
        $configuration->method('toArray')->willReturn([]);
        $configuration->expects(self::never())->method('getUnmatchedPathPatternsForTool');

        $request = new ToolRunRequest('rector', dryRun: true, pathOverride: '/project/src');

        self::assertSame([], $this->createService($configuration)->collectWarnings($request, self::PROJECT_ROOT));
    }

    #[Test]
    public function collectWarningsReportsDeprecatedPathOptionsAlsoWithPathOverride(): void
    {
        $configuration = $this->createMock(ConfigurationInterface::class);
        $configuration->method('toArray')->willReturn([
            'quality-tools' => ['paths' => ['additional' => ['src/']]],
        ]);

        $request = new ToolRunRequest('rector', dryRun: true, pathOverride: '/project/src');
        $warnings = $this->createService($configuration)->collectWarnings($request, self::PROJECT_ROOT);

        self::assertCount(1, $warnings);
        self::assertSame(MessageSeverity::Warning, $warnings[0]->severity);
        self::assertStringContainsString('"paths.additional" has no effect', $warnings[0]->text);
    }

    private function request(string $tool): ToolRunRequest
    {
        return new ToolRunRequest($tool, dryRun: true);
    }

    private function createService(ConfigurationInterface $configuration): ScanPathService
    {
        $configLoader = $this->createMock(ConfigurationLoaderInterface::class);
        $configLoader->method('load')->with(self::PROJECT_ROOT)->willReturn($configuration);

        return new ScanPathService($configLoader);
    }

    /**
     * @param list<string> $resolvedPaths
     * @param list<string> $toolPaths
     * @param list<string> $scanPaths
     */
    private function createConfiguration(string $tool, array $resolvedPaths, array $toolPaths, array $scanPaths): ConfigurationInterface
    {
        $configuration = $this->createMock(ConfigurationInterface::class);
        $configuration->method('getResolvedPathsForTool')->with($tool)->willReturn($resolvedPaths);
        $configuration->method('getToolPaths')->with($tool)->willReturn($toolPaths);
        $configuration->method('getScanPaths')->willReturn($scanPaths);

        return $configuration;
    }
}
