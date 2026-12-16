<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tests\Unit\Tool\Runner;

use Cpsit\QualityTools\Configuration\ConfigurationInterface;
use Cpsit\QualityTools\Configuration\ConfigurationLoaderInterface;
use Cpsit\QualityTools\Messaging\MessageSeverity;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunRequest;
use Cpsit\QualityTools\Tool\Runner\ScanPathWarnings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(ScanPathWarnings::class)]
final class ScanPathWarningsTest extends TestCase
{
    private const string PROJECT_ROOT = '/project';

    #[Test]
    public function collectReturnsOneWarningPerUnmatchedPattern(): void
    {
        $configuration = $this->createMock(ConfigurationInterface::class);
        $configuration->expects(self::once())
            ->method('getUnmatchedPathPatternsForTool')
            ->with('rector')
            ->willReturn(['missing/*/', 'src/**/*.php']);
        $configLoader = $this->createMock(ConfigurationLoaderInterface::class);
        $configLoader->method('load')->with(self::PROJECT_ROOT)->willReturn($configuration);

        $warnings = ScanPathWarnings::collect($configLoader, self::PROJECT_ROOT, new ToolRunRequest('rector', dryRun: true));

        self::assertCount(2, $warnings);
        self::assertSame(MessageSeverity::Warning, $warnings[0]->severity);
        self::assertSame(
            'Scan path pattern "missing/*/" matches no file or directory and is ignored.',
            $warnings[0]->text,
        );
        self::assertSame(['pattern' => 'src/**/*.php', 'tool' => 'rector'], $warnings[1]->context);
    }

    #[Test]
    public function collectReturnsNoWarningsWhenEveryPatternMatches(): void
    {
        $configuration = $this->createMock(ConfigurationInterface::class);
        $configuration->method('getUnmatchedPathPatternsForTool')->willReturn([]);
        $configLoader = $this->createMock(ConfigurationLoaderInterface::class);
        $configLoader->method('load')->willReturn($configuration);

        self::assertSame([], ScanPathWarnings::collect($configLoader, self::PROJECT_ROOT, new ToolRunRequest('phpstan', dryRun: true)));
    }

    #[Test]
    public function collectIgnoresConfiguredPathsWhenPathOverrideIsGiven(): void
    {
        $configuration = $this->createMock(ConfigurationInterface::class);
        $configuration->method('toArray')->willReturn([]);
        $configuration->expects(self::never())->method('getUnmatchedPathPatternsForTool');
        $configLoader = $this->createMock(ConfigurationLoaderInterface::class);
        $configLoader->method('load')->willReturn($configuration);

        $request = new ToolRunRequest('rector', dryRun: true, pathOverride: '/project/src');

        self::assertSame([], ScanPathWarnings::collect($configLoader, self::PROJECT_ROOT, $request));
    }

    #[Test]
    public function collectReportsDeprecatedPathOptionsAlsoWithPathOverride(): void
    {
        $configuration = $this->createMock(ConfigurationInterface::class);
        $configuration->method('toArray')->willReturn([
            'quality-tools' => ['paths' => ['additional' => ['src/']]],
        ]);
        $configLoader = $this->createMock(ConfigurationLoaderInterface::class);
        $configLoader->method('load')->willReturn($configuration);

        $request = new ToolRunRequest('rector', dryRun: true, pathOverride: '/project/src');
        $warnings = ScanPathWarnings::collect($configLoader, self::PROJECT_ROOT, $request);

        self::assertCount(1, $warnings);
        self::assertSame(MessageSeverity::Warning, $warnings[0]->severity);
        self::assertStringContainsString('"paths.additional" has no effect', $warnings[0]->text);
    }
}
