<?php

declare(strict_types=1);

$installPath = realpath(\Composer\InstalledVersions::getRootPackage()['install_path']);

$config = \TYPO3\CodingStandards\CsFixerConfig::create();

if (\Cpsit\QualityTools\Tool\ExcludePaths::isProvided()) {
    // Run by qt: the paths come from the command line. The finder is left without
    // directories, so PHP CS Fixer adds them to it and keeps this filter (ADR-0007).
    $excludePaths = \Cpsit\QualityTools\Tool\ExcludePaths::fromEnvironment();
    $config->getFinder()->filter(
        static fn (\SplFileInfo $file): bool => !\Cpsit\QualityTools\Tool\ExcludePaths::matches(
            (string) $file->getRealPath(),
            $excludePaths,
        ),
    );

    return $config;
}

// Default scan paths when PHP CS Fixer is run directly
$scanPaths = [
    $installPath . '/config/system',
    $installPath . '/packages',
];

// Add all scan paths to the finder
foreach ($scanPaths as $path) {
    if (is_dir($path)) {
        $config->getFinder()->in($path);
    }
}

return $config;
