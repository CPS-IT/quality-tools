<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tests\Unit\Tool;

use Cpsit\QualityTools\Tool\PhpVersionTarget;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpVersionTarget::class)]
final class PhpVersionTargetTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The variable may be set in the environment that runs the tests
        unset($_SERVER[PhpVersionTarget::ENVIRONMENT_VARIABLE]);
    }

    protected function tearDown(): void
    {
        unset($_SERVER[PhpVersionTarget::ENVIRONMENT_VARIABLE]);

        parent::tearDown();
    }

    /**
     * @return array<string, array{0: string, 1: int}>
     */
    public static function versionProvider(): array
    {
        return [
            'minor only' => ['8.3', 80300],
            'next minor' => ['8.4', 80400],
            'with patch level' => ['8.4.12', 80400],
        ];
    }

    #[Test]
    #[DataProvider('versionProvider')]
    public function toIdConvertsVersionToRectorPhpVersionId(string $version, int $expected): void
    {
        self::assertSame($expected, PhpVersionTarget::fromString($version)->toId());
    }

    #[Test]
    public function fromStringRejectsInvalidVersion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        PhpVersionTarget::fromString('latest');
    }

    #[Test]
    public function constraintFromUsesTargetVersionAsUpperBound(): void
    {
        self::assertSame('8.2.0-8.4.99', PhpVersionTarget::fromString('8.4')->constraintFrom('8.2.0'));
    }

    #[Test]
    public function constraintFromUsesTargetVersionAsLowerBoundWhenBelowMinimum(): void
    {
        self::assertSame('8.1.0-8.1.99', PhpVersionTarget::fromString('8.1')->constraintFrom('8.2.0'));
    }

    #[Test]
    public function fromEnvironmentReadsVersionSetByRunner(): void
    {
        $_SERVER[PhpVersionTarget::ENVIRONMENT_VARIABLE] = '8.4';

        self::assertSame(80400, PhpVersionTarget::fromEnvironment('8.3')->toId());
    }

    #[Test]
    public function fromEnvironmentFallsBackToDefault(): void
    {
        unset($_SERVER[PhpVersionTarget::ENVIRONMENT_VARIABLE]);

        self::assertSame(80300, PhpVersionTarget::fromEnvironment('8.3')->toId());
    }

    #[Test]
    public function fromEnvironmentFallsBackToDefaultForInvalidValue(): void
    {
        $_SERVER[PhpVersionTarget::ENVIRONMENT_VARIABLE] = 'not-a-version';

        self::assertSame(80300, PhpVersionTarget::fromEnvironment('8.3')->toId());
    }
}
