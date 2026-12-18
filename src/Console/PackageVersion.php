<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Console;

use Composer\InstalledVersions;

/**
 * Resolves the version of an installed Composer package for display.
 *
 * Uses the version Composer recorded at install time (a tag such as 14.1.0,
 * or a branch alias such as dev-main for a source checkout). Falls back to
 * self::FALLBACK_VERSION when the package is not recorded.
 */
final readonly class PackageVersion
{
    public const string PACKAGE_NAME = 'cpsit/quality-tools';
    public const string FALLBACK_VERSION = 'dev';

    public function __construct(
        private string $packageName = self::PACKAGE_NAME,
    ) {
    }

    public function resolve(): string
    {
        try {
            if (!InstalledVersions::isInstalled($this->packageName)) {
                return self::FALLBACK_VERSION;
            }

            $version = InstalledVersions::getPrettyVersion($this->packageName);
        } catch (\OutOfBoundsException) {
            return self::FALLBACK_VERSION;
        }

        if ($version === null || $version === '') {
            return self::FALLBACK_VERSION;
        }

        return $version;
    }
}
