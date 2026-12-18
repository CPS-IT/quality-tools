<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tests\Unit\Console;

use Composer\InstalledVersions;
use Cpsit\QualityTools\Console\PackageVersion;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(PackageVersion::class)]
final class PackageVersionTest extends TestCase
{
    #[Test]
    public function resolveReturnsVersionRecordedByComposer(): void
    {
        $expected = InstalledVersions::getPrettyVersion(PackageVersion::PACKAGE_NAME);

        self::assertNotNull($expected);
        self::assertSame($expected, (new PackageVersion())->resolve());
    }

    #[Test]
    public function resolveDoesNotReturnTheFormerHardcodedVersion(): void
    {
        self::assertNotSame('1.0.0-dev', (new PackageVersion())->resolve());
    }

    #[Test]
    public function resolveReturnsFallbackForPackageNotInstalled(): void
    {
        $version = new PackageVersion('cpsit/package-that-is-not-installed');

        self::assertSame(PackageVersion::FALLBACK_VERSION, $version->resolve());
    }
}
