<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tests\Unit\Console\Output;

use Cpsit\QualityTools\Console\Output\ToolRunInfoDisplay;
use Cpsit\QualityTools\Messaging\Message;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunDescription;
use Cpsit\QualityTools\Utility\MemoryCalculator;
use Cpsit\QualityTools\Utility\ProjectMetrics;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Output\BufferedOutput;

#[CoversClass(ToolRunInfoDisplay::class)]
final class ToolRunInfoDisplayTest extends TestCase
{
    #[Test]
    public function displayShowsWarningsBeforeTargetPaths(): void
    {
        $description = new ToolRunDescription(
            toolName: 'rector',
            configPath: '/config/rector.php',
            targetPaths: ['/project/packages/a'],
            warnings: [Message::warning('Scan path pattern "missing/*" matches no file or directory and is ignored.')],
        );
        $output = new BufferedOutput();

        (new ToolRunInfoDisplay(new MemoryCalculator()))->display($description, $output);

        $text = $output->fetch();
        $warningPosition = strpos($text, 'Warning: Scan path pattern "missing/*" matches no file or directory and is ignored.');
        self::assertNotFalse($warningPosition);
        self::assertGreaterThan($warningPosition, strpos($text, '[1] /project/packages/a'));
    }

    #[Test]
    public function displayShowsNoWarningLineWithoutWarnings(): void
    {
        $description = new ToolRunDescription(
            toolName: 'rector',
            configPath: '/config/rector.php',
            targetPaths: ['/project/packages/a'],
        );
        $output = new BufferedOutput();

        (new ToolRunInfoDisplay(new MemoryCalculator()))->display($description, $output);

        self::assertStringNotContainsString('Warning:', $output->fetch());
    }

    #[Test]
    public function displayShowsMemoryLimitOfTheRunner(): void
    {
        $description = new ToolRunDescription(
            toolName: 'phpstan',
            configPath: '/config/phpstan.neon',
            targetPaths: ['/project/packages/a'],
            metrics: new ProjectMetrics(['php' => ['fileCount' => 1, 'lineCount' => 3]]),
            memoryLimit: '768M',
        );
        $output = new BufferedOutput();

        (new ToolRunInfoDisplay(new MemoryCalculator()))->display($description, $output);

        self::assertStringContainsString('Tool-specific memory: 768M', $output->fetch());
    }
}
