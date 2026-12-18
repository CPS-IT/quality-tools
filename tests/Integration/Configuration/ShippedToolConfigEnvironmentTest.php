<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tests\Integration\Configuration;

use Composer\InstalledVersions;
use Cpsit\QualityTools\Tests\Unit\TestHelper;
use Cpsit\QualityTools\Tool\ExcludePaths;
use Cpsit\QualityTools\Tool\PhpVersionTarget;
use PhpCsFixer\Config;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The shipped tool configurations read the exclude paths and the PHP version
 * that qt passes in environment variables (ADR-0012).
 *
 * Each test runs in its own process: the Rector configurations need a package
 * of type "project", which is registered in the global InstalledVersions data.
 */
#[RunTestsInSeparateProcesses]
final class ShippedToolConfigEnvironmentTest extends TestCase
{
    private const string CONFIG_DIR = __DIR__ . '/../../../config';

    private string $projectRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->projectRoot = (string) realpath(TestHelper::createTempDirectory('qt_shipped_config_'));
        $_SERVER[ExcludePaths::ENVIRONMENT_VARIABLE] = ExcludePaths::toEnvironmentValue([$this->projectRoot . '/packages/legacy']);
        $_SERVER[PhpVersionTarget::ENVIRONMENT_VARIABLE] = '8.4';
    }

    protected function tearDown(): void
    {
        unset($_SERVER[ExcludePaths::ENVIRONMENT_VARIABLE], $_SERVER[PhpVersionTarget::ENVIRONMENT_VARIABLE]);
        TestHelper::removeDirectory($this->projectRoot);

        parent::tearDown();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rectorConfigProvider(): array
    {
        return [
            'rector.php' => ['rector.php'],
            'rector-typo3-14.php' => ['rector-typo3-14.php'],
            'rector-typo3-13.php' => ['rector-typo3-13.php'],
        ];
    }

    #[Test]
    #[DataProvider('rectorConfigProvider')]
    public function rectorConfigUsesExcludePathsAndPhpVersionFromEnvironment(string $file): void
    {
        $this->registerProjectPackage();

        $builder = require self::CONFIG_DIR . '/' . $file;

        self::assertIsObject($builder);
        self::assertSame(80400, $this->readProperty($builder, 'phpVersion'));
        self::assertContains($this->projectRoot . '/packages/legacy', $this->readProperty($builder, 'skip'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function fractorConfigProvider(): array
    {
        return [
            'fractor.php' => ['fractor.php'],
            'fractor-typo3-14.php' => ['fractor-typo3-14.php'],
            'fractor-typo3-13.php' => ['fractor-typo3-13.php'],
        ];
    }

    #[Test]
    #[DataProvider('fractorConfigProvider')]
    public function fractorConfigUsesExcludePathsFromEnvironment(string $file): void
    {
        $builder = require self::CONFIG_DIR . '/' . $file;

        self::assertIsObject($builder);
        self::assertContains($this->projectRoot . '/packages/legacy', $this->readProperty($builder, 'skip'));
    }

    #[Test]
    public function phpCsFixerConfigFiltersExcludePathsFromEnvironment(): void
    {
        foreach (['packages/a/Classes/Kept.php', 'packages/legacy/Classes/Excluded.php'] as $file) {
            mkdir(\dirname($this->projectRoot . '/' . $file), 0o777, true);
            file_put_contents($this->projectRoot . '/' . $file, "<?php\n");
        }

        $config = require self::CONFIG_DIR . '/php-cs-fixer.php';
        self::assertInstanceOf(Config::class, $config);

        // PHP CS Fixer adds the paths given on the command line to the finder of the config
        $finder = $config->getFinder();
        self::assertInstanceOf(\Symfony\Component\Finder\Finder::class, $finder);
        $files = [];
        foreach ($finder->in($this->projectRoot . '/packages') as $file) {
            $files[] = $file->getRealPath();
        }

        self::assertSame([$this->projectRoot . '/packages/a/Classes/Kept.php'], $files);
    }

    /**
     * The Rector configurations look up the TYPO3 project as installed package of
     * type "project", which this package does not have.
     */
    private function registerProjectPackage(): void
    {
        $installed = require __DIR__ . '/../../../vendor/composer/installed.php';
        $installed['versions']['test/project'] = [
            'pretty_version' => '1.0.0',
            'version' => '1.0.0.0',
            'reference' => null,
            'type' => 'project',
            'install_path' => $this->projectRoot,
            'aliases' => [],
            'dev_requirement' => false,
        ];
        InstalledVersions::reload($installed);
    }

    private function readProperty(object $object, string $property): mixed
    {
        return (new \ReflectionProperty($object, $property))->getValue($object);
    }
}
