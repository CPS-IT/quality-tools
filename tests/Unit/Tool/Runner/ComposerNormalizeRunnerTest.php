<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tests\Unit\Tool\Runner;

use Cpsit\QualityTools\Configuration\ConfigurationInterface;
use Cpsit\QualityTools\Configuration\ConfigurationLoaderInterface;
use Cpsit\QualityTools\Messaging\BufferingOutputCollector;
use Cpsit\QualityTools\Messaging\MessageSeverity;
use Cpsit\QualityTools\Service\ProcessExecutor;
use Cpsit\QualityTools\Service\ProjectEnvironment;
use Cpsit\QualityTools\Tool\Runner\ComposerNormalizeRunner;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunRequest;
use Cpsit\QualityTools\Utility\VendorDirectoryDetector;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

#[CoversClass(ComposerNormalizeRunner::class)]
final class ComposerNormalizeRunnerTest extends TestCase
{
    private string $packageRoot;

    private ProjectEnvironment $projectEnv;

    private string $fixtureRoot;

    /** @var ConfigurationLoaderInterface&\PHPUnit\Framework\MockObject\MockObject */
    private \PHPUnit\Framework\MockObject\MockObject $configLoader;

    /** @var ConfigurationInterface&\PHPUnit\Framework\MockObject\MockObject */
    private \PHPUnit\Framework\MockObject\MockObject $configuration;

    protected function setUp(): void
    {
        parent::setUp();

        $this->packageRoot = \dirname(__DIR__, 4);
        putenv('QT_PROJECT_ROOT=' . $this->packageRoot);
        VendorDirectoryDetector::clearCache();

        $this->projectEnv = new ProjectEnvironment(new VendorDirectoryDetector());

        $this->fixtureRoot = sys_get_temp_dir() . '/qt-composer-normalize-' . bin2hex(random_bytes(4));
        $filesystem = new Filesystem();
        foreach (['packages/a', 'packages/group/b', 'packages/a/vendor/x', 'packages/a/node_modules/y', 'packages/.hidden'] as $directory) {
            $filesystem->dumpFile($this->fixtureRoot . '/' . $directory . '/composer.json', '{}');
        }
        $filesystem->mkdir($this->fixtureRoot . '/config/system');

        $this->configuration = $this->createMock(ConfigurationInterface::class);
        $this->configLoader = $this->createMock(ConfigurationLoaderInterface::class);
        $this->configLoader->method('load')->willReturn($this->configuration);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->fixtureRoot);
        putenv('QT_PROJECT_ROOT');
        VendorDirectoryDetector::clearCache();

        parent::tearDown();
    }

    #[Test]
    public function supportedToolsReturnsExpectedNames(): void
    {
        $runner = $this->createRunner();

        self::assertSame(['composer-normalize'], $runner->supportedTools());
    }

    #[Test]
    public function runBuildsCorrectCommandForProjectRoot(): void
    {
        // The package root has a composer.json, so it should be found
        $this->configuration->method('getResolvedPathsForTool')
            ->with('composer-normalize')
            ->willReturn([]);

        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('composer-normalize', dryRun: false);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        // Command should end with composer normalize <path>/composer.json
        self::assertSame('normalize', $capturedCommand[1]);
        self::assertStringEndsWith('/composer.json', $capturedCommand[2]);
    }

    #[Test]
    public function runPassesDryRunAndDiffFlags(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('composer-normalize')
            ->willReturn([]);

        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('composer-normalize', dryRun: true);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertContains('--dry-run', $capturedCommand);
        self::assertContains('--diff', $capturedCommand);
    }

    #[Test]
    public function runOmitsDryRunFlag(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('composer-normalize')
            ->willReturn([]);

        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('composer-normalize', dryRun: false);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertNotContains('--dry-run', $capturedCommand);
        self::assertNotContains('--diff', $capturedCommand);
    }

    #[Test]
    public function runUsesPathOverride(): void
    {
        $checkedFiles = $this->runAndCollectCheckedFiles(new ToolRunRequest(
            'composer-normalize',
            dryRun: false,
            pathOverride: $this->fixtureRoot . '/packages/a',
        ));

        self::assertSame([$this->fixtureRoot . '/packages/a/composer.json'], $checkedFiles);
    }

    #[Test]
    public function runReturnsErrorWhenNoComposerJsonFound(): void
    {
        $this->configuration->method('getToolPaths')
            ->with('composer-normalize')
            ->willReturn(['configured/']);
        $this->configuration->method('getResolvedPathsForTool')
            ->with('composer-normalize')
            ->willReturn(['/nonexistent/path']);

        $runner = $this->createRunnerWithExitCode(0);
        $request = new ToolRunRequest('composer-normalize', dryRun: false);

        $result = $runner->run($request, new BufferingOutputCollector());

        self::assertSame(1, $result->exitCode);
        self::assertTrue($result->hasWarnings());
        $warnings = $result->getMessagesBySeverity(MessageSeverity::Warning);
        self::assertCount(1, $warnings);
        self::assertStringContainsString('No composer.json files found', $warnings[0]->text);
    }

    #[Test]
    public function runChecksProjectRootAndComposerJsonFilesBelowScanPathsByDefault(): void
    {
        $this->configuration->method('getToolPaths')
            ->with('composer-normalize')
            ->willReturn([]);
        $this->configuration->method('getResolvedPathsForTool')
            ->with('composer-normalize')
            ->willReturn([$this->fixtureRoot . '/packages', $this->fixtureRoot . '/config/system']);

        $checkedFiles = $this->runAndCollectCheckedFiles(new ToolRunRequest('composer-normalize', dryRun: true));

        self::assertSame([
            $this->packageRoot . '/composer.json',
            $this->fixtureRoot . '/packages/a/composer.json',
            $this->fixtureRoot . '/packages/group/b/composer.json',
        ], $checkedFiles);
    }

    #[Test]
    public function runSkipsVendorNodeModulesAndHiddenDirectories(): void
    {
        $this->configuration->method('getToolPaths')
            ->with('composer-normalize')
            ->willReturn(['packages/a']);
        $this->configuration->method('getResolvedPathsForTool')
            ->with('composer-normalize')
            ->willReturn([$this->fixtureRoot . '/packages/a']);

        $checkedFiles = $this->runAndCollectCheckedFiles(new ToolRunRequest('composer-normalize', dryRun: true));

        self::assertSame([$this->fixtureRoot . '/packages/a/composer.json'], $checkedFiles);
    }

    #[Test]
    public function runSkipsExcludedDirectories(): void
    {
        $this->configuration->method('getToolPaths')
            ->with('composer-normalize')
            ->willReturn(['packages']);
        $this->configuration->method('getResolvedPathsForTool')
            ->with('composer-normalize')
            ->willReturn([$this->fixtureRoot . '/packages']);
        $this->configuration->method('getResolvedExcludePathsForTool')
            ->with('composer-normalize', [$this->fixtureRoot . '/packages'])
            ->willReturn([realpath($this->fixtureRoot . '/packages/group')]);

        $checkedFiles = $this->runAndCollectCheckedFiles(new ToolRunRequest('composer-normalize', dryRun: true));

        self::assertSame([$this->fixtureRoot . '/packages/a/composer.json'], $checkedFiles);
    }

    #[Test]
    public function runSkipsUnreadableDirectoriesWithWarning(): void
    {
        if (\function_exists('posix_getuid') && posix_getuid() === 0) {
            self::markTestSkipped('Directory permissions do not apply to root.');
        }

        $locked = $this->fixtureRoot . '/packages/locked';
        (new Filesystem())->dumpFile($locked . '/composer.json', '{}');
        chmod($locked, 0o000);

        $this->configuration->method('getToolPaths')
            ->with('composer-normalize')
            ->willReturn(['packages']);
        $this->configuration->method('getResolvedPathsForTool')
            ->with('composer-normalize')
            ->willReturn([$this->fixtureRoot . '/packages']);

        $checkedFiles = [];
        $executor = new ProcessExecutor(function (array $command) use (&$checkedFiles): Process {
            $checkedFiles[] = $command[array_key_last($command)];

            return $this->createMockProcess(0);
        });

        try {
            $result = (new ComposerNormalizeRunner($executor, $this->projectEnv, $this->configLoader))
                ->run(new ToolRunRequest('composer-normalize', dryRun: true), new BufferingOutputCollector());
        } finally {
            chmod($locked, 0o755);
        }

        self::assertSame([
            $this->fixtureRoot . '/packages/a/composer.json',
            $this->fixtureRoot . '/packages/group/b/composer.json',
        ], $checkedFiles);
        $warnings = $result->getMessagesBySeverity(MessageSeverity::Warning);
        self::assertCount(1, $warnings);
        self::assertSame('Skipped unreadable directory: ' . $locked, $warnings[0]->text);
    }

    #[Test]
    public function runChecksEachComposerJsonOnlyOnce(): void
    {
        $this->configuration->method('getToolPaths')
            ->with('composer-normalize')
            ->willReturn(['packages', 'packages/a']);
        $this->configuration->method('getResolvedPathsForTool')
            ->with('composer-normalize')
            ->willReturn([$this->fixtureRoot . '/packages', $this->fixtureRoot . '/packages/a']);

        $checkedFiles = $this->runAndCollectCheckedFiles(new ToolRunRequest('composer-normalize', dryRun: true));

        self::assertSame([
            $this->fixtureRoot . '/packages/a/composer.json',
            $this->fixtureRoot . '/packages/group/b/composer.json',
        ], $checkedFiles);
    }

    #[Test]
    public function runDoesNotAddProjectRootWhenToolPathsAreConfigured(): void
    {
        $this->configuration->method('getToolPaths')
            ->with('composer-normalize')
            ->willReturn(['packages/group']);
        $this->configuration->method('getResolvedPathsForTool')
            ->with('composer-normalize')
            ->willReturn([$this->fixtureRoot . '/packages/group']);

        $checkedFiles = $this->runAndCollectCheckedFiles(new ToolRunRequest('composer-normalize', dryRun: true));

        self::assertSame([$this->fixtureRoot . '/packages/group/b/composer.json'], $checkedFiles);
    }

    #[Test]
    public function runIteratesOverMultiplePaths(): void
    {
        $this->configuration->method('getToolPaths')
            ->with('composer-normalize')
            ->willReturn(['configured/']);
        $this->configuration->method('getResolvedPathsForTool')
            ->with('composer-normalize')
            ->willReturn([$this->fixtureRoot . '/packages/a', $this->fixtureRoot . '/packages/group']);

        $checkedFiles = $this->runAndCollectCheckedFiles(new ToolRunRequest('composer-normalize', dryRun: false));

        self::assertCount(2, $checkedFiles);
    }

    #[Test]
    public function runAggregatesExitCodes(): void
    {
        // Use the package root twice
        $this->configuration->method('getToolPaths')
            ->with('composer-normalize')
            ->willReturn(['configured/']);
        $this->configuration->method('getResolvedPathsForTool')
            ->with('composer-normalize')
            ->willReturn([$this->packageRoot, $this->packageRoot]);

        $callCount = 0;
        $executor = new ProcessExecutor(function () use (&$callCount): Process {
            ++$callCount;
            // First call succeeds, second fails
            $exitCode = $callCount === 1 ? 0 : 1;

            return $this->createMockProcess($exitCode);
        });

        $runner = new ComposerNormalizeRunner($executor, $this->projectEnv, $this->configLoader);
        $request = new ToolRunRequest('composer-normalize', dryRun: false);

        $result = $runner->run($request, new BufferingOutputCollector());

        // Should return the non-zero exit code
        self::assertSame(1, $result->exitCode);
    }

    #[Test]
    public function runReturnsSuccessWhenAllPathsSucceed(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('composer-normalize')
            ->willReturn([$this->packageRoot]);

        $runner = $this->createRunnerWithExitCode(0);
        $request = new ToolRunRequest('composer-normalize', dryRun: false);

        $result = $runner->run($request, new BufferingOutputCollector());

        self::assertSame(0, $result->exitCode);
        self::assertTrue($result->isSuccessful());
    }

    #[Test]
    public function runSkipsPathsWithoutComposerJson(): void
    {
        $this->configuration->method('getToolPaths')
            ->with('composer-normalize')
            ->willReturn(['configured/']);
        $this->configuration->method('getResolvedPathsForTool')
            ->with('composer-normalize')
            ->willReturn(['/nonexistent/path', $this->fixtureRoot . '/config/system', $this->fixtureRoot . '/packages/a']);

        $checkedFiles = $this->runAndCollectCheckedFiles(new ToolRunRequest('composer-normalize', dryRun: false));

        self::assertSame([$this->fixtureRoot . '/packages/a/composer.json'], $checkedFiles);
    }

    #[Test]
    public function runWritesCheckingMessageToCollector(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('composer-normalize')
            ->willReturn([$this->packageRoot]);

        $runner = $this->createRunnerWithExitCode(0);
        $collector = new BufferingOutputCollector();
        $request = new ToolRunRequest('composer-normalize', dryRun: false);

        $runner->run($request, $collector);

        $output = $collector->getOutput();
        self::assertStringContainsString('Checking composer.json:', $output);
    }

    /**
     * @return list<string>
     */
    private function runAndCollectCheckedFiles(ToolRunRequest $request): array
    {
        $checkedFiles = [];
        $executor = new ProcessExecutor(function (array $command) use (&$checkedFiles): Process {
            $checkedFiles[] = $command[array_key_last($command)];

            return $this->createMockProcess(0);
        });

        (new ComposerNormalizeRunner($executor, $this->projectEnv, $this->configLoader))
            ->run($request, new BufferingOutputCollector());

        return $checkedFiles;
    }

    /**
     * @return array<string, array{0: bool, 1: int|null}>
     */
    public static function timeoutProvider(): array
    {
        return [
            'lint run' => [true, ProcessExecutor::PROCESS_TIMEOUT_SECONDS],
            'fix run' => [false, null],
        ];
    }

    #[Test]
    #[DataProvider('timeoutProvider')]
    public function runUsesProcessTimeoutOnlyForDryRun(bool $dryRun, ?int $expectedTimeout): void
    {
        $process = $this->createMock(Process::class);
        $process->method('getExitCode')->willReturn(0);
        $process->expects(self::once())->method('setTimeout')->with($expectedTimeout);
        $runner = $this->createRunner(new ProcessExecutor(static fn (): Process => $process));

        $runner->run(new ToolRunRequest('composer-normalize', dryRun: $dryRun), new BufferingOutputCollector());
    }

    private function createRunner(?ProcessExecutor $executor = null): ComposerNormalizeRunner
    {
        $executor ??= $this->createMockExecutor();

        return new ComposerNormalizeRunner($executor, $this->projectEnv, $this->configLoader);
    }

    /**
     * @param list<string>|null $capturedCommand
     */
    private function createRunnerCapturingCommand(?array &$capturedCommand): ComposerNormalizeRunner
    {
        $executor = $this->createCapturingExecutor($capturedCommand);

        return new ComposerNormalizeRunner($executor, $this->projectEnv, $this->configLoader);
    }

    private function createRunnerWithExitCode(int $exitCode): ComposerNormalizeRunner
    {
        $executor = $this->createMockExecutor($exitCode);

        return new ComposerNormalizeRunner($executor, $this->projectEnv, $this->configLoader);
    }

    private function createMockExecutor(int $exitCode = 0): ProcessExecutor
    {
        $process = $this->createMockProcess($exitCode);

        return new ProcessExecutor(static fn (): Process => $process);
    }

    /**
     * @param list<string>|null $capturedCommand
     */
    private function createCapturingExecutor(?array &$capturedCommand): ProcessExecutor
    {
        return new ProcessExecutor(function (array $command) use (&$capturedCommand): Process {
            $capturedCommand = $command;

            return $this->createMockProcess(0);
        });
    }

    private function createMockProcess(int $exitCode): Process
    {
        $process = $this->createMock(Process::class);
        $process->method('getExitCode')->willReturn($exitCode);
        $process->method('getCommandLine')->willReturn('mocked-command');
        $process->method('run')->willReturn(0);

        return $process;
    }
}
