<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tests\Unit\Tool\Runner;

use Cpsit\QualityTools\Configuration\ConfigurationInterface;
use Cpsit\QualityTools\Configuration\ConfigurationLoaderInterface;
use Cpsit\QualityTools\Messaging\BufferingOutputCollector;
use Cpsit\QualityTools\Service\MemoryOptimizer;
use Cpsit\QualityTools\Service\ProcessExecutor;
use Cpsit\QualityTools\Service\ProjectEnvironment;
use Cpsit\QualityTools\Tool\Runner\DTO\ToolRunRequest;
use Cpsit\QualityTools\Tool\Runner\FractorRunner;
use Cpsit\QualityTools\Utility\MemoryCalculator;
use Cpsit\QualityTools\Utility\ProjectAnalyzer;
use Cpsit\QualityTools\Utility\VendorDirectoryDetector;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

#[CoversClass(FractorRunner::class)]
final class FractorRunnerTest extends TestCase
{
    private string $packageRoot;

    private ProjectEnvironment $projectEnv;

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

        $this->configuration = $this->createMock(ConfigurationInterface::class);
        $this->configLoader = $this->createMock(ConfigurationLoaderInterface::class);
        $this->configLoader->method('load')->willReturn($this->configuration);
    }

    protected function tearDown(): void
    {
        putenv('QT_PROJECT_ROOT');
        VendorDirectoryDetector::clearCache();

        parent::tearDown();
    }

    #[Test]
    public function supportedToolsReturnsExpectedNames(): void
    {
        $runner = $this->createRunner();

        self::assertSame(['fractor'], $runner->supportedTools());
    }

    #[Test]
    public function runSelectsTypo3V13ConfigWhenLevelIsTypo3V13(): void
    {
        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommandWithLevel('typo3-13', $capturedCommand);
        $runner->run(new ToolRunRequest('fractor', dryRun: false), new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertStringEndsWith('/config/fractor-typo3-13.php', $capturedCommand[2]);
    }

    #[Test]
    public function runSelectsTypo3V14ConfigWhenLevelIsTypo3V14(): void
    {
        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommandWithLevel('typo3-14', $capturedCommand);
        $runner->run(new ToolRunRequest('fractor', dryRun: false), new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertStringEndsWith('/config/fractor-typo3-14.php', $capturedCommand[2]);
    }

    #[Test]
    public function runFallsBackToDefaultLevelConfigWhenLevelIsInvalid(): void
    {
        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommandWithLevel('typo3-12', $capturedCommand);
        $runner->run(new ToolRunRequest('fractor', dryRun: false), new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertStringEndsWith(
            '/config/fractor-' . ConfigurationInterface::DEFAULT_FRACTOR_LEVEL . '.php',
            $capturedCommand[2],
        );
    }

    #[Test]
    public function versionedConfigsTargetTheirTypo3Version(): void
    {
        $configDir = $this->packageRoot . '/config';

        self::assertStringContainsString('Typo3LevelSetList::UP_TO_TYPO3_13', (string) file_get_contents($configDir . '/fractor-typo3-13.php'));
        self::assertStringContainsString('Typo3LevelSetList::UP_TO_TYPO3_14', (string) file_get_contents($configDir . '/fractor-typo3-14.php'));
        self::assertStringContainsString("require __DIR__ . '/fractor-typo3-14.php'", (string) file_get_contents($configDir . '/fractor.php'));
    }

    #[Test]
    public function runBuildsCorrectCommand(): void
    {
        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('fractor', dryRun: false);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertStringEndsWith('/fractor', $capturedCommand[0]);
        self::assertSame('process', $capturedCommand[1]);
        self::assertStringStartsWith('--config=', $capturedCommand[2]);
        self::assertStringEndsWith('/config/fractor-typo3-14.php', $capturedCommand[2]);
    }

    #[Test]
    public function runPassesDryRunFlag(): void
    {
        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('fractor', dryRun: true);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertContains('--dry-run', $capturedCommand);
    }

    #[Test]
    public function runOmitsDryRunFlag(): void
    {
        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('fractor', dryRun: false);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertNotContains('--dry-run', $capturedCommand);
    }

    #[Test]
    public function runUsesConfigOverride(): void
    {
        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('fractor', dryRun: false, configOverride: '/custom/fractor.php');

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertContains('--config=/custom/fractor.php', $capturedCommand);
    }

    #[Test]
    public function runUsesPathOverride(): void
    {
        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('fractor', dryRun: false, pathOverride: '/custom/path');

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertContains('/custom/path', $capturedCommand);
    }

    #[Test]
    public function runUsesConfigurationPaths(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('fractor')
            ->willReturn(['/project/packages']);

        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('fractor', dryRun: false);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertContains('/project/packages', $capturedCommand);
    }

    #[Test]
    public function runFallsBackToProjectRootWhenNoPathsConfigured(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('fractor')
            ->willReturn([]);

        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('fractor', dryRun: false);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertContains($this->packageRoot, $capturedCommand);
    }

    #[Test]
    public function runSetsQtDynamicPathsEnvVar(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('fractor')
            ->willReturn(['/project/packages', '/project/config']);

        $capturedEnv = null;
        $executor = new ProcessExecutor(function (array $command, string $cwd, array $env) use (&$capturedEnv): Process {
            $capturedEnv = $env;

            return $this->createMockProcess(0);
        });

        $runner = new FractorRunner($executor, $this->projectEnv, $this->configLoader);
        $request = new ToolRunRequest('fractor', dryRun: false);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedEnv);
        self::assertArrayHasKey('QT_DYNAMIC_PATHS', $capturedEnv);

        $decoded = json_decode($capturedEnv['QT_DYNAMIC_PATHS'], true);
        self::assertSame(['/project/packages', '/project/config'], $decoded);
    }

    #[Test]
    public function runDoesNotSetQtDynamicPathsEnvVarWhenPathOverrideUsed(): void
    {
        $capturedEnv = null;
        $executor = new ProcessExecutor(function (array $command, string $cwd, array $env) use (&$capturedEnv): Process {
            $capturedEnv = $env;

            return $this->createMockProcess(0);
        });

        $runner = new FractorRunner($executor, $this->projectEnv, $this->configLoader);
        $request = new ToolRunRequest('fractor', dryRun: false, pathOverride: '/custom/path');

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedEnv);
        self::assertArrayNotHasKey('QT_DYNAMIC_PATHS', $capturedEnv);
    }

    #[Test]
    public function runPrependsPhpMemoryLimitWhenMemoryOptimizerIsPresent(): void
    {
        $memoryOptimizer = new MemoryOptimizer(new ProjectAnalyzer(), new MemoryCalculator());

        $capturedCommand = null;
        $executor = $this->createCapturingExecutor($capturedCommand);
        $runner = new FractorRunner($executor, $this->projectEnv, $this->configLoader, $memoryOptimizer);
        $request = new ToolRunRequest('fractor', dryRun: false);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertSame('php', $capturedCommand[0]);
        self::assertSame('-d', $capturedCommand[1]);
        self::assertStringStartsWith('memory_limit=', $capturedCommand[2]);
        self::assertMatchesRegularExpression('/^memory_limit=\d+M$/', $capturedCommand[2]);
        self::assertStringEndsWith('/fractor', $capturedCommand[3]);
    }

    #[Test]
    public function runReturnsExitCode(): void
    {
        $runner = $this->createRunnerWithExitCode(3);
        $request = new ToolRunRequest('fractor', dryRun: false);

        $result = $runner->run($request, new BufferingOutputCollector());

        self::assertSame(3, $result->exitCode);
    }

    /**
     * @param list<string>|null $capturedCommand
     */
    private function createRunnerCapturingCommandWithLevel(string $level, ?array &$capturedCommand): FractorRunner
    {
        $configuration = $this->createMock(ConfigurationInterface::class);
        $configuration->method('getToolConfig')->with('fractor')->willReturn(['level' => $level]);
        $configuration->method('getResolvedPathsForTool')->willReturn([]);

        $configLoader = $this->createMock(ConfigurationLoaderInterface::class);
        $configLoader->method('load')->willReturn($configuration);

        return new FractorRunner($this->createCapturingExecutor($capturedCommand), $this->projectEnv, $configLoader);
    }

    #[Test]
    public function runPassesResolvedExcludePathsInEnvironment(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('fractor')
            ->willReturn(['/project/packages']);
        $this->configuration->method('getResolvedExcludePathsForTool')
            ->with('fractor', ['/project/packages'])
            ->willReturn(['/project/packages/legacy', '/project/packages/*/Tests']);

        $capturedEnv = [];
        $executor = new ProcessExecutor(function (array $command, string $cwd, array $env) use (&$capturedEnv): Process {
            $capturedEnv = $env;

            return $this->createMockProcess(0);
        });

        $runner = new FractorRunner($executor, $this->projectEnv, $this->configLoader);
        $runner->run(new ToolRunRequest('fractor', dryRun: true), new BufferingOutputCollector());

        self::assertSame(
            '["/project/packages/legacy","/project/packages/*/Tests"]',
            $capturedEnv['QT_EXCLUDE_PATHS'] ?? null,
        );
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

        $runner->run(new ToolRunRequest('fractor', dryRun: $dryRun), new BufferingOutputCollector());
    }

    private function createRunner(?ProcessExecutor $executor = null): FractorRunner
    {
        $executor ??= $this->createMockExecutor();

        return new FractorRunner($executor, $this->projectEnv, $this->configLoader);
    }

    /**
     * @param list<string>|null $capturedCommand
     */
    private function createRunnerCapturingCommand(?array &$capturedCommand): FractorRunner
    {
        $executor = $this->createCapturingExecutor($capturedCommand);

        return new FractorRunner($executor, $this->projectEnv, $this->configLoader);
    }

    private function createRunnerWithExitCode(int $exitCode): FractorRunner
    {
        $executor = $this->createMockExecutor($exitCode);

        return new FractorRunner($executor, $this->projectEnv, $this->configLoader);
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
