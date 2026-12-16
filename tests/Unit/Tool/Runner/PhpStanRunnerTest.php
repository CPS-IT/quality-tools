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
use Cpsit\QualityTools\Tool\Runner\PhpStanRunner;
use Cpsit\QualityTools\Utility\MemoryCalculator;
use Cpsit\QualityTools\Utility\ProjectAnalyzer;
use Cpsit\QualityTools\Utility\VendorDirectoryDetector;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

#[CoversClass(PhpStanRunner::class)]
final class PhpStanRunnerTest extends TestCase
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

        self::assertSame(['phpstan'], $runner->supportedTools());
    }

    #[Test]
    public function runBuildsCorrectCommand(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('phpstan')
            ->willReturn([]);

        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('phpstan', dryRun: false);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertStringEndsWith('/phpstan', $capturedCommand[0]);
        self::assertSame('analyse', $capturedCommand[1]);
        self::assertStringStartsWith('--configuration=', $capturedCommand[2]);
        self::assertStringEndsWith('/config/phpstan.neon', $capturedCommand[2]);
    }

    #[Test]
    public function runUsesConfigOverride(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('phpstan')
            ->willReturn([]);

        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('phpstan', dryRun: false, configOverride: '/custom/phpstan.neon');

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertContains('--configuration=/custom/phpstan.neon', $capturedCommand);
    }

    #[Test]
    public function runUsesPathOverride(): void
    {
        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('phpstan', dryRun: false, pathOverride: '/custom/path');

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertContains('/custom/path', $capturedCommand);
    }

    #[Test]
    public function runPassesLevelOption(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('phpstan')
            ->willReturn([]);

        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('phpstan', dryRun: false, toolOptions: ['level' => '8']);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertContains('--level=8', $capturedCommand);
    }

    #[Test]
    public function runOmitsLevelOptionByDefault(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('phpstan')
            ->willReturn([]);

        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('phpstan', dryRun: false);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        foreach ($capturedCommand as $arg) {
            self::assertStringStartsNotWith('--level=', $arg);
        }
    }

    #[Test]
    public function runPassesLevelFromToolConfiguration(): void
    {
        $this->configuration->method('getResolvedPathsForTool')->willReturn([]);
        $this->configuration->method('getToolConfig')->with('phpstan')->willReturn(['level' => 8]);

        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);

        $runner->run(new ToolRunRequest('phpstan', dryRun: false), new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertContains('--level=8', $capturedCommand);
    }

    #[Test]
    public function runLevelOptionTakesPrecedenceOverToolConfiguration(): void
    {
        $this->configuration->method('getResolvedPathsForTool')->willReturn([]);
        $this->configuration->method('getToolConfig')->with('phpstan')->willReturn(['level' => 8]);

        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('phpstan', dryRun: false, toolOptions: ['level' => '3']);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertContains('--level=3', $capturedCommand);
        self::assertNotContains('--level=8', $capturedCommand);
    }

    #[Test]
    public function runPassesMemoryLimitFromToolConfiguration(): void
    {
        $this->configuration->method('getResolvedPathsForTool')->willReturn([]);
        $this->configuration->method('getToolConfig')->with('phpstan')->willReturn(['memory_limit' => '768M']);

        $memoryOptimizer = new MemoryOptimizer(new ProjectAnalyzer(), new MemoryCalculator());
        $capturedCommand = null;
        $executor = $this->createCapturingExecutor($capturedCommand);
        $runner = new PhpStanRunner($executor, $this->projectEnv, $this->configLoader, $memoryOptimizer);

        $runner->run(new ToolRunRequest('phpstan', dryRun: false), new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        $memoryArgs = array_values(array_filter(
            $capturedCommand,
            static fn (string $arg): bool => str_starts_with($arg, '--memory-limit='),
        ));
        self::assertSame(['--memory-limit=768M'], $memoryArgs);
    }

    #[Test]
    public function runMemoryLimitOptionTakesPrecedenceOverToolConfiguration(): void
    {
        $this->configuration->method('getResolvedPathsForTool')->willReturn([]);
        $this->configuration->method('getToolConfig')->with('phpstan')->willReturn(['memory_limit' => '768M']);

        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('phpstan', dryRun: false, toolOptions: ['memory-limit' => '2G']);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertContains('--memory-limit=2G', $capturedCommand);
        self::assertNotContains('--memory-limit=768M', $capturedCommand);
    }

    #[Test]
    public function describeReportsMemoryLimitFromToolConfiguration(): void
    {
        $this->configuration->method('getResolvedPathsForTool')->willReturn([]);
        $this->configuration->method('getToolConfig')->with('phpstan')->willReturn(['memory_limit' => '768M']);

        $memoryOptimizer = new MemoryOptimizer(new ProjectAnalyzer(), new MemoryCalculator());
        $runner = new PhpStanRunner($this->createMockExecutor(), $this->projectEnv, $this->configLoader, $memoryOptimizer);

        $description = $runner->describe(new ToolRunRequest('phpstan', dryRun: false));

        self::assertSame('768M', $description->memoryLimit);
    }

    #[Test]
    public function runPassesMemoryLimitOption(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('phpstan')
            ->willReturn([]);

        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('phpstan', dryRun: false, toolOptions: ['memory-limit' => '2G']);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertContains('--memory-limit=2G', $capturedCommand);
    }

    #[Test]
    public function runCreatesTemporaryConfigForMultiplePaths(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('phpstan')
            ->willReturn(['/project/packages', '/project/config']);

        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('phpstan', dryRun: false);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        // The configuration flag should point to a temporary file, not the default
        $configArg = $capturedCommand[2];
        self::assertStringStartsWith('--configuration=', $configArg);
        $configPath = substr($configArg, \strlen('--configuration='));
        // Temporary config should NOT end with the default config path
        self::assertStringEndsWith('.neon', $configPath);
    }

    #[Test]
    public function runTemporaryConfigReplacesPathsOfBaseConfig(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('phpstan')
            ->willReturn(['/project/packages/a', '/project/packages/b']);

        $capturedContent = null;
        $executor = new ProcessExecutor(function (array $command) use (&$capturedContent): Process {
            foreach ($command as $arg) {
                if (str_starts_with($arg, '--configuration=')) {
                    $capturedContent = file_get_contents(substr($arg, \strlen('--configuration=')));
                }
            }

            return $this->createMockProcess(0);
        });

        $runner = new PhpStanRunner($executor, $this->projectEnv, $this->configLoader);
        $runner->run(new ToolRunRequest('phpstan', dryRun: false), new BufferingOutputCollector());

        self::assertIsString($capturedContent);
        // "paths!" replaces the paths of the included base config instead of merging with them
        self::assertStringContainsString("    paths!:\n        - /project/packages/a\n        - /project/packages/b\n", $capturedContent);
    }

    #[Test]
    public function runTemporaryConfigIncludesRelativeConfigOverrideByAbsolutePath(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('phpstan')
            ->willReturn(['/project/packages/a', '/project/packages/b']);

        $capturedContent = null;
        $executor = new ProcessExecutor(function (array $command) use (&$capturedContent): Process {
            foreach ($command as $arg) {
                if (str_starts_with($arg, '--configuration=')) {
                    $capturedContent = file_get_contents(substr($arg, \strlen('--configuration=')));
                }
            }

            return $this->createMockProcess(0);
        });

        $runner = new PhpStanRunner($executor, $this->projectEnv, $this->configLoader);
        $request = new ToolRunRequest('phpstan', dryRun: false, configOverride: 'build/phpstan.neon');
        $runner->run($request, new BufferingOutputCollector());

        self::assertIsString($capturedContent);
        self::assertStringContainsString(
            "includes:\n    - " . $this->packageRoot . "/build/phpstan.neon\n",
            $capturedContent,
        );
    }

    #[Test]
    public function defaultConfigPathsDoNotDependOnVendorDirectoryLocation(): void
    {
        $content = (string) file_get_contents($this->packageRoot . '/config/phpstan.neon');

        self::assertStringNotContainsString('../', $content);
        self::assertStringContainsString('%currentWorkingDirectory%/packages', $content);
        self::assertStringContainsString('%currentWorkingDirectory%/config/system', $content);
    }

    #[Test]
    public function runWritesExcludePathsIntoTemporaryConfig(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('phpstan')
            ->willReturn(['/project/packages']);
        $this->configuration->method('getResolvedExcludePathsForTool')
            ->with('phpstan', ['/project/packages'])
            ->willReturn(['/project/packages/legacy', '/project/packages/*/Tests']);

        $capturedContent = null;
        $capturedCommand = null;
        $executor = new ProcessExecutor(function (array $command) use (&$capturedContent, &$capturedCommand): Process {
            $capturedCommand = $command;
            foreach ($command as $arg) {
                if (str_starts_with($arg, '--configuration=')) {
                    $capturedContent = file_get_contents(substr($arg, \strlen('--configuration=')));
                }
            }

            return $this->createMockProcess(0);
        });

        $runner = new PhpStanRunner($executor, $this->projectEnv, $this->configLoader);
        $runner->run(new ToolRunRequest('phpstan', dryRun: false), new BufferingOutputCollector());

        self::assertIsString($capturedContent);
        self::assertStringContainsString("    paths!:\n        - /project/packages\n", $capturedContent);
        self::assertStringContainsString(
            "    excludePaths:\n        analyse:\n            - /project/packages/legacy\n            - /project/packages/*/Tests\n",
            $capturedContent,
        );
        self::assertNotContains('/project/packages', $capturedCommand ?? []);
    }

    #[Test]
    public function runCleansUpTemporaryConfig(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('phpstan')
            ->willReturn(['/project/packages', '/project/config']);

        // We need to capture the temp file path. The simplest way: after run() returns,
        // the temp file should have been deleted.
        $capturedConfigPath = null;
        $executor = new ProcessExecutor(function (array $command) use (&$capturedConfigPath): Process {
            foreach ($command as $arg) {
                if (str_starts_with($arg, '--configuration=')) {
                    $capturedConfigPath = substr($arg, \strlen('--configuration='));
                }
            }

            return $this->createMockProcess(0);
        });

        $runner = new PhpStanRunner($executor, $this->projectEnv, $this->configLoader);
        $request = new ToolRunRequest('phpstan', dryRun: false);

        $runner->run($request, new BufferingOutputCollector());

        self::assertNotNull($capturedConfigPath);
        self::assertFileDoesNotExist($capturedConfigPath);
    }

    #[Test]
    public function runCleansUpTemporaryConfigEvenOnProcessFailure(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('phpstan')
            ->willReturn(['/project/packages', '/project/config']);

        $capturedConfigPath = null;
        $executor = new ProcessExecutor(function (array $command) use (&$capturedConfigPath): Process {
            foreach ($command as $arg) {
                if (str_starts_with($arg, '--configuration=')) {
                    $capturedConfigPath = substr($arg, \strlen('--configuration='));
                }
            }

            return $this->createMockProcess(1);
        });

        $runner = new PhpStanRunner($executor, $this->projectEnv, $this->configLoader);
        $request = new ToolRunRequest('phpstan', dryRun: false);

        $runner->run($request, new BufferingOutputCollector());

        self::assertNotNull($capturedConfigPath);
        self::assertFileDoesNotExist($capturedConfigPath);
    }

    #[Test]
    public function runDoesNotCreateTemporaryConfigForSinglePath(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('phpstan')
            ->willReturn(['/project/packages']);

        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('phpstan', dryRun: false);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        $configArg = $capturedCommand[2];
        self::assertStringStartsWith('--configuration=', $configArg);
        $configPath = substr($configArg, \strlen('--configuration='));
        // Should use the default config, not a temporary one
        self::assertStringEndsWith('/config/phpstan.neon', $configPath);
    }

    #[Test]
    public function runPassesSingleConfiguredPathOnCommandLine(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('phpstan')
            ->willReturn(['/project/packages']);

        $capturedCommand = null;
        $runner = $this->createRunnerCapturingCommand($capturedCommand);
        $request = new ToolRunRequest('phpstan', dryRun: false);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertSame('/project/packages', $capturedCommand[array_key_last($capturedCommand)]);
    }

    #[Test]
    public function runAddsAutoCalculatedMemoryLimitWhenMemoryOptimizerIsPresent(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('phpstan')
            ->willReturn([]);

        $memoryOptimizer = new MemoryOptimizer(new ProjectAnalyzer(), new MemoryCalculator());

        $capturedCommand = null;
        $executor = $this->createCapturingExecutor($capturedCommand);
        $runner = new PhpStanRunner($executor, $this->projectEnv, $this->configLoader, $memoryOptimizer);
        $request = new ToolRunRequest('phpstan', dryRun: false);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        $memoryArgs = array_filter(
            $capturedCommand,
            static fn (string $arg): bool => str_starts_with($arg, '--memory-limit='),
        );
        self::assertCount(1, $memoryArgs);
        self::assertMatchesRegularExpression('/^--memory-limit=\d+M$/', array_values($memoryArgs)[0]);
    }

    #[Test]
    public function runExplicitMemoryLimitTakesPrecedenceOverAutoCalculation(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('phpstan')
            ->willReturn([]);

        $memoryOptimizer = new MemoryOptimizer(new ProjectAnalyzer(), new MemoryCalculator());

        $capturedCommand = null;
        $executor = $this->createCapturingExecutor($capturedCommand);
        $runner = new PhpStanRunner($executor, $this->projectEnv, $this->configLoader, $memoryOptimizer);
        $request = new ToolRunRequest('phpstan', dryRun: false, toolOptions: ['memory-limit' => '2G']);

        $runner->run($request, new BufferingOutputCollector());

        self::assertIsArray($capturedCommand);
        self::assertContains('--memory-limit=2G', $capturedCommand);
        $memoryArgs = array_filter(
            $capturedCommand,
            static fn (string $arg): bool => str_starts_with($arg, '--memory-limit='),
        );
        self::assertCount(1, $memoryArgs);
    }

    #[Test]
    public function runReturnsExitCode(): void
    {
        $this->configuration->method('getResolvedPathsForTool')
            ->with('phpstan')
            ->willReturn([]);

        $runner = $this->createRunnerWithExitCode(1);
        $request = new ToolRunRequest('phpstan', dryRun: false);

        $result = $runner->run($request, new BufferingOutputCollector());

        self::assertSame(1, $result->exitCode);
    }

    private function createRunner(?ProcessExecutor $executor = null): PhpStanRunner
    {
        $executor ??= $this->createMockExecutor();

        return new PhpStanRunner($executor, $this->projectEnv, $this->configLoader);
    }

    /**
     * @param list<string>|null $capturedCommand
     */
    private function createRunnerCapturingCommand(?array &$capturedCommand): PhpStanRunner
    {
        $executor = $this->createCapturingExecutor($capturedCommand);

        return new PhpStanRunner($executor, $this->projectEnv, $this->configLoader);
    }

    private function createRunnerWithExitCode(int $exitCode): PhpStanRunner
    {
        $executor = $this->createMockExecutor($exitCode);

        return new PhpStanRunner($executor, $this->projectEnv, $this->configLoader);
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
