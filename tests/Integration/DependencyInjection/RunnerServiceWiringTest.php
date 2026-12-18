<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tests\Integration\DependencyInjection;

use Cpsit\QualityTools\DependencyInjection\ServiceContainer;
use Cpsit\QualityTools\Service\ScanPathService;
use Cpsit\QualityTools\Service\ToolConfigFileReader;
use Cpsit\QualityTools\Tool\Runner\ComposerNormalizeRunner;
use Cpsit\QualityTools\Tool\Runner\FractorRunner;
use Cpsit\QualityTools\Tool\Runner\PhpCsFixerRunner;
use Cpsit\QualityTools\Tool\Runner\PhpStanRunner;
use Cpsit\QualityTools\Tool\Runner\RectorRunner;
use Cpsit\QualityTools\Tool\Runner\TypoScriptLintRunner;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The runners get their shared services from the container instead of
 * creating their own instances (GL#84).
 */
final class RunnerServiceWiringTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Start from a fresh container, independent of earlier tests
        ServiceContainer::reset();
    }

    protected function tearDown(): void
    {
        ServiceContainer::reset();

        parent::tearDown();
    }

    /**
     * @return array<string, array{class-string, string, class-string}>
     */
    public static function injectedServiceProvider(): array
    {
        $cases = [];
        foreach ([RectorRunner::class, PhpCsFixerRunner::class, FractorRunner::class, TypoScriptLintRunner::class, ComposerNormalizeRunner::class, PhpStanRunner::class] as $runner) {
            $cases[substr(strrchr($runner, '\\') ?: $runner, 1) . ' scan paths'] = [$runner, 'scanPathService', ScanPathService::class];
        }
        $cases['TypoScriptLintRunner tool config file reader'] = [TypoScriptLintRunner::class, 'toolConfigFileReader', ToolConfigFileReader::class];
        $cases['PhpStanRunner tool config file reader'] = [PhpStanRunner::class, 'toolConfigFileReader', ToolConfigFileReader::class];

        return $cases;
    }

    /**
     * @param class-string $runnerClass
     * @param class-string $serviceClass
     */
    #[Test]
    #[DataProvider('injectedServiceProvider')]
    public function runnerUsesServiceFromContainer(string $runnerClass, string $property, string $serviceClass): void
    {
        $runner = ServiceContainer::get($runnerClass);

        $injected = (new \ReflectionProperty($runnerClass, $property))->getValue($runner);

        self::assertSame(ServiceContainer::get($serviceClass), $injected);
    }
}
