<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tests\Unit\Service;

use Cpsit\QualityTools\Service\ProcessExecutor;
use Cpsit\QualityTools\Service\ProjectEnvironment;
use Cpsit\QualityTools\Service\ToolConfigFileReader;
use Cpsit\QualityTools\Tests\Unit\TestHelper;
use Cpsit\QualityTools\Utility\VendorDirectoryDetector;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

#[CoversClass(ToolConfigFileReader::class)]
final class ToolConfigFileReaderTest extends TestCase
{
    private const string PROJECT_ROOT = '/project';

    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = TestHelper::createTempDirectory('tool_config_file_reader_test_');
        putenv('QT_PROJECT_ROOT=' . \dirname(__DIR__, 3));
        VendorDirectoryDetector::clearCache();
    }

    protected function tearDown(): void
    {
        TestHelper::removeDirectory($this->tempDir);
        putenv('QT_PROJECT_ROOT');
        VendorDirectoryDetector::clearCache();
    }

    #[Test]
    public function readTypoScriptFilePatternsReturnsStringPatterns(): void
    {
        $configPath = $this->tempDir . '/typoscript-lint.yml';
        file_put_contents($configPath, "filePatterns:\n  - '*.typoscript'\n  - 42\n  - '*.ts'\n");

        self::assertSame(['*.typoscript', '*.ts'], $this->createReader()->readTypoScriptFilePatterns($configPath));
    }

    #[Test]
    public function readTypoScriptFilePatternsReturnsEmptyListWithoutPatterns(): void
    {
        $configPath = $this->tempDir . '/typoscript-lint.yml';
        file_put_contents($configPath, "sniffs: []\n");

        self::assertSame([], $this->createReader()->readTypoScriptFilePatterns($configPath));
    }

    #[Test]
    public function readTypoScriptFilePatternsReturnsEmptyListForMissingFile(): void
    {
        self::assertSame([], $this->createReader()->readTypoScriptFilePatterns($this->tempDir . '/missing.yml'));
    }

    #[Test]
    public function readTypoScriptFilePatternsFallsBackToDefaultPatternsForInvalidYaml(): void
    {
        $configPath = $this->tempDir . '/typoscript-lint.yml';
        file_put_contents($configPath, "filePatterns: [\n");

        self::assertSame(['*.typoscript', '*.tsconfig'], $this->createReader()->readTypoScriptFilePatterns($configPath));
    }

    #[Test]
    public function readPhpStanPathsMakesRelativePathsAbsolute(): void
    {
        $commands = [];
        $reader = $this->createReader($this->createDumpExecutor(json_encode(['paths' => ['packages', '/abs/src', '', 7]], \JSON_THROW_ON_ERROR), $commands));

        self::assertSame(['/project/packages', '/abs/src'], $reader->readPhpStanPaths('/config/phpstan.neon', self::PROJECT_ROOT));
        self::assertSame(['dump-parameters', '--configuration=/config/phpstan.neon', '--json'], \array_slice($commands[0], 1));
    }

    #[Test]
    public function readPhpStanPathsRunsDumpParametersOncePerConfiguration(): void
    {
        $commands = [];
        $reader = $this->createReader($this->createDumpExecutor(json_encode(['paths' => ['/abs']], \JSON_THROW_ON_ERROR), $commands));

        $reader->readPhpStanPaths('/config/phpstan.neon', self::PROJECT_ROOT);
        $reader->readPhpStanPaths('/config/phpstan.neon', self::PROJECT_ROOT);
        $reader->readPhpStanPaths('/config/other.neon', self::PROJECT_ROOT);

        self::assertCount(2, $commands);
    }

    #[Test]
    public function readPhpStanPathsReturnsEmptyListForUnreadableOutput(): void
    {
        $commands = [];

        self::assertSame([], $this->createReader($this->createDumpExecutor('not json', $commands))->readPhpStanPaths('/c.neon', self::PROJECT_ROOT));
        self::assertSame([], $this->createReader($this->createDumpExecutor('{"level":6}', $commands))->readPhpStanPaths('/c.neon', self::PROJECT_ROOT));
    }

    #[Test]
    public function readPhpStanPathsReturnsEmptyListWhenDumpParametersFails(): void
    {
        $commands = [];

        self::assertSame([], $this->createReader($this->createDumpExecutor('{"paths":["/abs"]}', $commands, 1))->readPhpStanPaths('/c.neon', self::PROJECT_ROOT));
    }

    private function createReader(?ProcessExecutor $executor = null): ToolConfigFileReader
    {
        $executor ??= new ProcessExecutor(fn (): Process => $this->createMock(Process::class));

        return new ToolConfigFileReader($executor, new ProjectEnvironment(new VendorDirectoryDetector()));
    }

    /**
     * @param list<list<string>> $commands
     */
    private function createDumpExecutor(string $output, array &$commands, int $exitCode = 0): ProcessExecutor
    {
        return new ProcessExecutor(function (array $command) use ($output, $exitCode, &$commands): Process {
            $commands[] = $command;
            $process = $this->createMock(Process::class);
            $process->method('getExitCode')->willReturn($exitCode);
            $process->method('getOutput')->willReturn($output);

            return $process;
        });
    }
}
