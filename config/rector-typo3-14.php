<?php

// This file contains the Rector configuration targeting TYPO3 v14.
// Selected with tools.rector.level: "typo3-14" (default) or explicitly:
//   vendor/bin/qt lint:rector --config vendor/cpsit/quality-tools/config/rector-typo3-14.php

declare(strict_types=1);

use Cpsit\QualityTools\Tool\ExcludePaths;
use Cpsit\QualityTools\Tool\PhpVersionTarget;
use Rector\Config\RectorConfig;
use Rector\PostRector\Rector\NameImportingPostRector;
use Rector\TypeDeclaration\Rector\ClassMethod\AddVoidReturnTypeWhereNoReturnRector;
use Ssch\TYPO3Rector\CodeQuality\General\ExtEmConfRector;
use Ssch\TYPO3Rector\Configuration\Typo3Option;
use Ssch\TYPO3Rector\Set\Typo3LevelSetList;
use Ssch\TYPO3Rector\Set\Typo3SetList;
use Ssch\TYPO3Rector\TYPO314\v0\MoveSchedulerFrequencyOptionsToTCARector;


$installedProjects = \Composer\InstalledVersions::getInstalledPackagesByType('project');
if (count($installedProjects) === 0) {
    throw new \RuntimeException('This project is not installed as a dependency of a TYPO3 project.');
}
if (count($installedProjects) > 1) {
    error_log('We found multiple projects installed as dependencies. Please remove all but one of them from composer.json and run composer update.');
}
if (count($installedProjects) === 1) {
    $projectName = $installedProjects[0];
    $installPath = \Composer\InstalledVersions::getInstallPath($projectName);
}

// Default scan paths for TYPO3 v14
$scanPaths = [
    $installPath . '/config/system',
    $installPath . '/packages',
];

// PHP version from project.php_version or tools.rector.php_version, passed by qt;
// 8.3 when Rector is run directly
$phpVersion = PhpVersionTarget::fromEnvironment('8.3');

return RectorConfig::configure()
    ->withPaths($scanPaths)
    ->withPhpVersion($phpVersion->toId())
    ->withSets([
        // add Rector Rules/Sets here
        Typo3SetList::CODE_QUALITY,
        Typo3SetList::GENERAL,
        Typo3LevelSetList::UP_TO_TYPO3_14,
    ])
    // To have a better analysis from PHPStan, we teach it here some more things
    ->withPHPStanConfigs([Typo3Option::PHPSTAN_FOR_RECTOR_PATH])
    ->withRules([
        AddVoidReturnTypeWhereNoReturnRector::class,
    ])
    ->withConfiguredRule(ExtEmConfRector::class, [
        ExtEmConfRector::PHP_VERSION_CONSTRAINT => $phpVersion->constraintFrom('8.2.0'),
        ExtEmConfRector::TYPO3_VERSION_CONSTRAINT => '14.0.0-14.99.99',
        ExtEmConfRector::ADDITIONAL_VALUES_TO_BE_REMOVED => [],
    ])
    // If you use withImportNames(), you should consider excluding some TYPO3 files.
    ->withSkip([
        // @see https://github.com/sabbelasichon/typo3-rector/issues/2536
        $installPath . '/**/Configuration/ExtensionBuilder/*',
        // @todo remove this, obsolete since TYPO3 11.4
        NameImportingPostRector::class => [
            'ext_localconf.php',
            // This line can be removed since TYPO3 11.4, see https://docs.typo3.org/c/typo3/cms-core/main/en-us/Changelog/11.4/Important-94280-MoveContentsOfExtPhpIntoLocalScopes.html
            'ext_tables.php',
        ],
        // Crashes with null dim on append-syntax array assignments unrelated to Scheduler.
        // @see https://github.com/sabbelasichon/typo3-rector/issues/4882
        MoveSchedulerFrequencyOptionsToTCARector::class,
        // paths.exclude from .quality-tools.yaml, passed by qt (ADR-0007)
        ...ExcludePaths::fromEnvironment(),
    ]);
