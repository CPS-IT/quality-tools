<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tests\Unit\Service;

use Cpsit\QualityTools\Service\FilesystemService;
use Cpsit\QualityTools\Service\PathResolutionService;
use Cpsit\QualityTools\Service\SecurityService;
use Cpsit\QualityTools\Tests\Unit\TestHelper;
use Cpsit\QualityTools\Utility\VendorDirectoryDetector;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Unit test for PathResolutionService.
 *
 * Tests the extracted business logic for path resolution (Step 4.1).
 */
final class PathResolutionServiceTest extends TestCase
{
    private PathResolutionService $pathResolutionService;

    protected function setUp(): void
    {
        $securityService = new SecurityService();
        $filesystem = new Filesystem();
        $filesystemService = new FilesystemService($filesystem, $securityService);
        $this->pathResolutionService = new PathResolutionService($filesystemService, new VendorDirectoryDetector());
    }

    public function testGetScanPathsWithConfiguredValue(): void
    {
        $data = [
            'quality-tools' => [
                'paths' => [
                    'scan' => ['src/', 'lib/'],
                ],
            ],
        ];

        $result = $this->pathResolutionService->getScanPaths($data);

        self::assertSame(['src/', 'lib/'], $result);
    }

    public function testGetScanPathsWithDefaultValue(): void
    {
        $data = [];

        $result = $this->pathResolutionService->getScanPaths($data);

        self::assertSame(['packages/', 'config/system/'], $result);
    }

    public function testGetExcludePathsWithConfiguredValue(): void
    {
        $data = [
            'quality-tools' => [
                'paths' => [
                    'exclude' => ['tmp/', 'cache/'],
                ],
            ],
        ];

        $result = $this->pathResolutionService->getExcludePaths($data);

        self::assertSame(['tmp/', 'cache/'], $result);
    }

    public function testGetExcludePathsWithDefaultValue(): void
    {
        $data = [];

        $result = $this->pathResolutionService->getExcludePaths($data);

        $expected = ['var/', 'vendor/', 'public/', '_assets/', 'fileadmin/', 'typo3/', 'Tests/', 'tests/', 'typo3conf/'];
        self::assertSame($expected, $result);
    }

    public function testGetToolPathsWithConfiguredPaths(): void
    {
        $data = [
            'quality-tools' => [
                'tools' => [
                    'rector' => [
                        'paths' => ['scan' => ['src/', 'packages/']],
                    ],
                ],
            ],
        ];

        $result = $this->pathResolutionService->getToolPaths($data, 'rector');

        self::assertSame(['src/', 'packages/'], $result);
    }

    public function testGetToolPathsWithDefaultValue(): void
    {
        $data = [];

        $result = $this->pathResolutionService->getToolPaths($data, 'rector');

        self::assertSame([], $result);
    }

    public function testGetToolPathsWithValidNestedStructure(): void
    {
        $data = [
            'quality-tools' => [
                'tools' => [
                    'rector' => [
                        'paths' => ['scan' => ['custom/']],
                    ],
                ],
            ],
        ];

        $result = $this->pathResolutionService->getToolPaths($data, 'rector');

        self::assertSame(['custom/'], $result);
    }

    public function testGetToolPathsWithEmptyScanKey(): void
    {
        $data = [
            'quality-tools' => [
                'tools' => [
                    'rector' => [
                        'paths' => ['scan' => []],
                    ],
                ],
            ],
        ];

        $result = $this->pathResolutionService->getToolPaths($data, 'rector');

        self::assertSame([], $result);
    }

    public function testGetToolPathsWithMissingPathsKey(): void
    {
        $data = [
            'quality-tools' => [
                'tools' => [
                    'rector' => ['enabled' => true],
                ],
            ],
        ];

        $result = $this->pathResolutionService->getToolPaths($data, 'rector');

        self::assertSame([], $result);
    }

    public function testGetResolvedPathsForToolResolvesConfiguredPathsAgainstProjectRoot(): void
    {
        $projectRoot = sys_get_temp_dir() . '/qt-tool-paths-' . uniqid('', true);
        mkdir($projectRoot . '/packages/a', 0o777, true);
        mkdir($projectRoot . '/packages/b', 0o777, true);

        $data = [
            'quality-tools' => [
                'tools' => [
                    'rector' => [
                        'paths' => ['scan' => ['packages/a/', './packages/b/', 'packages/missing/']],
                    ],
                ],
            ],
        ];

        try {
            $result = $this->pathResolutionService->getResolvedPathsForTool($data, 'rector', $projectRoot);

            self::assertSame(
                [realpath($projectRoot . '/packages/a'), realpath($projectRoot . '/packages/b')],
                $result,
            );
        } finally {
            rmdir($projectRoot . '/packages/a');
            rmdir($projectRoot . '/packages/b');
            rmdir($projectRoot . '/packages');
            rmdir($projectRoot);
        }
    }

    public function testGetResolvedPathsForToolResolvesToolLevelGlobPatterns(): void
    {
        $projectRoot = TestHelper::createTempDirectory('qt-tool-globs [x] ');
        mkdir($projectRoot . '/packages/a', 0o777, true);
        file_put_contents($projectRoot . '/packages/a/composer.json', '{}');

        $data = [
            'quality-tools' => [
                'tools' => [
                    'composer-normalize' => [
                        'paths' => ['scan' => ['packages/*/', 'packages/**', 'missing/*']],
                    ],
                ],
            ],
        ];

        try {
            self::assertSame(
                [realpath($projectRoot . '/packages/a')],
                $this->pathResolutionService->getResolvedPathsForTool($data, 'composer-normalize', $projectRoot),
            );
            self::assertSame(
                ['missing/*'],
                $this->pathResolutionService->getUnmatchedPathPatternsForTool($data, 'composer-normalize', $projectRoot),
            );
        } finally {
            TestHelper::removeDirectory($projectRoot);
        }
    }

    public function testGetResolvedPathsForToolResolvesGlobalGlobPatterns(): void
    {
        $projectRoot = TestHelper::createTempDirectory('qt-global-globs [x] ');
        mkdir($projectRoot . '/packages/a', 0o777, true);

        $data = [
            'quality-tools' => [
                'paths' => ['scan' => ['./packages/*/', 'config/*/']],
            ],
        ];

        try {
            self::assertSame(
                [realpath($projectRoot . '/packages/a')],
                $this->pathResolutionService->getResolvedPathsForTool($data, 'rector', $projectRoot),
            );
            self::assertSame(
                ['config/*/'],
                $this->pathResolutionService->getUnmatchedPathPatternsForTool($data, 'rector', $projectRoot),
            );
        } finally {
            TestHelper::removeDirectory($projectRoot);
        }
    }

    public function testGetResolvedPathsForToolWithDefaultScanning(): void
    {
        $data = [
            'quality-tools' => [
                'paths' => [
                    'scan' => ['src/', 'app/'],
                ],
            ],
        ];

        $projectRoot = __DIR__ . '/../../..';
        $result = $this->pathResolutionService->getResolvedPathsForTool($data, 'rector', $projectRoot);

        // Should scan and resolve paths
        self::assertIsArray($result);
        // The exact result depends on what PathScanner finds in the actual project structure
    }

    public function testGetVendorPathWithCurrentProject(): void
    {
        // Use the actual project directory for testing
        $result = $this->pathResolutionService->getVendorPath(__DIR__ . '/../../..');

        // Should find vendor directory in the actual project
        self::assertNotNull($result);
        self::assertStringEndsWith('vendor', $result);
    }

    public function testGetVendorPathWithNonExistentDirectory(): void
    {
        // Use a non-existent directory
        $result = $this->pathResolutionService->getVendorPath('/non/existent/directory');

        self::assertNull($result);
    }

    public function testGetVendorBinPathWithCurrentProject(): void
    {
        // Use the actual project directory for testing
        $result = $this->pathResolutionService->getVendorBinPath(__DIR__ . '/../../..');

        // Should find vendor/bin directory in the actual project
        self::assertNotNull($result);
        self::assertStringEndsWith('vendor/bin', $result);
    }

    public function testGetVendorBinPathWithNonExistentDirectory(): void
    {
        // Use a non-existent directory
        $result = $this->pathResolutionService->getVendorBinPath('/non/existent/directory');

        self::assertNull($result);
    }

    public function testGetPathsConfig(): void
    {
        $data = [
            'quality-tools' => [
                'paths' => [
                    'scan' => ['src/'],
                    'exclude' => ['tmp/'],
                ],
            ],
        ];

        $result = $this->pathResolutionService->getPathsConfig($data);

        $expected = [
            'scan' => ['src/'],
            'exclude' => ['tmp/'],
        ];

        self::assertSame($expected, $result);
    }

    public function testOneInstanceResolvesPathsForSeveralProjectRoots(): void
    {
        $first = $this->createComposerProject('vendor', ['packages/first', 'vendor/acme/one']);
        $second = $this->createComposerProject('app/vendor', ['packages/second', 'app/vendor/acme/two']);
        $data = ['quality-tools' => ['paths' => ['scan' => ['packages/*', 'acme/*']]]];

        try {
            $firstRoot = (string) realpath($first);
            $secondRoot = (string) realpath($second);

            // Alternate between the roots: each call has to use its own root and vendor directory
            foreach ([1, 2] as $round) {
                self::assertSame(
                    [$firstRoot . '/packages/first', $firstRoot . '/vendor/acme/one'],
                    $this->pathResolutionService->getResolvedPathsForTool($data, 'rector', $first),
                    'first root, round ' . $round,
                );
                self::assertSame(
                    [$secondRoot . '/app/vendor/acme/two', $secondRoot . '/packages/second'],
                    $this->pathResolutionService->getResolvedPathsForTool($data, 'rector', $second),
                    'second root, round ' . $round,
                );
                self::assertSame($firstRoot . '/vendor', realpath((string) $this->pathResolutionService->getVendorPath($first)));
                self::assertSame($secondRoot . '/app/vendor', realpath((string) $this->pathResolutionService->getVendorPath($second)));
            }
        } finally {
            $this->removeComposerProject($first);
            $this->removeComposerProject($second);
        }
    }

    public function testClearVendorPathCache(): void
    {
        $projectRoot = __DIR__ . '/../../..';

        // First call
        $result1 = $this->pathResolutionService->getVendorPath($projectRoot);

        // Clear cache
        $this->pathResolutionService->clearVendorPathCache();

        // Second call should work - can't easily test caching without mocking,
        // but we can test that the method exists and doesn't break anything
        $result2 = $this->pathResolutionService->getVendorPath($projectRoot);

        self::assertSame($result1, $result2);
    }

    public function testClearAllCaches(): void
    {
        $projectRoot = __DIR__ . '/../../..';

        // Call some methods to potentially populate cache
        $this->pathResolutionService->getVendorPath($projectRoot);

        // Clear all caches - should not throw any errors
        $this->pathResolutionService->clearAllCaches();

        // Methods should still work after clearing cache
        $result = $this->pathResolutionService->getVendorPath($projectRoot);
        self::assertNotNull($result);
    }

    public function testGetResolvedExcludePathsForToolResolvesAgainstProjectRoot(): void
    {
        $projectRoot = $this->createProjectWithDirectories(['packages/a/Tests', 'packages/legacy', 'vendor/cpsit/pkg', 'var']);

        $data = [
            'quality-tools' => [
                'paths' => [
                    'exclude' => ['packages/legacy/', './var/', 'packages/*/Tests', 'missing/', 'vendor/'],
                ],
                'tools' => [
                    'rector' => [
                        'paths' => ['exclude' => ['packages/a/']],
                    ],
                ],
            ],
        ];

        try {
            $root = (string) realpath($projectRoot);
            $result = $this->pathResolutionService->getResolvedExcludePathsForTool(
                $data,
                'rector',
                $projectRoot,
                [$root . '/packages', $root . '/vendor/cpsit/pkg'],
            );

            // Literal entries are made absolute and kept only if they exist, glob entries are
            // expanded, and "vendor/" is dropped because it contains a scan path
            self::assertSame(
                [
                    $root . '/packages/legacy',
                    $root . '/var',
                    $root . '/packages/a/Tests',
                    $root . '/packages/a',
                ],
                $result,
            );
        } finally {
            $this->removeDirectory($projectRoot);
        }
    }

    public function testGetResolvedExcludePathsForToolUsesDefaultsWithoutConfiguration(): void
    {
        $projectRoot = $this->createProjectWithDirectories(['packages', 'var']);

        try {
            $root = (string) realpath($projectRoot);
            $result = $this->pathResolutionService->getResolvedExcludePathsForTool(
                [],
                'phpstan',
                $projectRoot,
                [$root . '/packages'],
            );

            self::assertSame([$root . '/var'], $result);
        } finally {
            $this->removeDirectory($projectRoot);
        }
    }

    public function testGetResolvedPathsForToolResolvesVendorNamespacePatterns(): void
    {
        $projectRoot = $this->createComposerProject('vendor', ['vendor/acme/one/Classes', 'vendor/acme/two/Classes', 'vendor/other/pkg']);
        $data = ['quality-tools' => ['paths' => ['scan' => ['acme/*/Classes']]]];

        try {
            $result = $this->pathResolutionService->getResolvedPathsForTool($data, 'rector', $projectRoot);

            $root = (string) realpath($projectRoot);
            self::assertSame([$root . '/vendor/acme/one/Classes', $root . '/vendor/acme/two/Classes'], $result);
            self::assertSame([], $this->pathResolutionService->getUnmatchedPathPatternsForTool($data, 'rector', $projectRoot));
        } finally {
            $this->removeComposerProject($projectRoot);
        }
    }

    public function testGetResolvedPathsForToolResolvesVendorEntriesInCustomVendorDir(): void
    {
        $projectRoot = $this->createComposerProject('app/vendor', ['app/vendor/acme/one/Classes', 'packages/site']);
        $data = ['quality-tools' => ['paths' => ['scan' => ['packages/', 'vendor/acme/*/Classes', 'acme/*']]]];

        try {
            $result = $this->pathResolutionService->getResolvedPathsForTool($data, 'rector', $projectRoot);

            $root = (string) realpath($projectRoot);
            self::assertSame(
                [$root . '/app/vendor/acme/one', $root . '/app/vendor/acme/one/Classes', $root . '/packages'],
                $result,
            );
        } finally {
            $this->removeComposerProject($projectRoot);
        }
    }

    public function testGetResolvedExcludePathsForToolResolvesVendorEntriesInCustomVendorDir(): void
    {
        $projectRoot = $this->createComposerProject('app/vendor', ['app/vendor/acme/one/Tests', 'app/vendor/other', 'vendor-assets']);
        $data = [
            'quality-tools' => [
                'paths' => ['exclude' => ['vendor/', 'vendor/acme/*/Tests', 'vendor/other', 'vendor-assets']],
            ],
        ];

        try {
            $root = (string) realpath($projectRoot);
            $result = $this->pathResolutionService->getResolvedExcludePathsForTool(
                $data,
                'rector',
                $projectRoot,
                [$root . '/app/vendor/acme/one'],
            );

            // "vendor/" is dropped because it contains a scan path; "vendor-assets"
            // is a project directory and not mapped to the vendor directory
            self::assertSame(
                [$root . '/app/vendor/acme/one/Tests', $root . '/app/vendor/other', $root . '/vendor-assets'],
                $result,
            );
        } finally {
            $this->removeComposerProject($projectRoot);
        }
    }

    public function testGetResolvedExcludePathsForToolDoesNotMatchAcrossDirectorySeparators(): void
    {
        $projectRoot = $this->createProjectWithDirectories(['packages/a/Tests', 'packages/a/Classes/Tests', 'packages/b']);
        $data = ['quality-tools' => ['paths' => ['exclude' => ['packages/*/Tests', 'packages/{b,c}']]]];

        try {
            $root = (string) realpath($projectRoot);
            $result = $this->pathResolutionService->getResolvedExcludePathsForTool($data, 'rector', $projectRoot, [$root . '/packages']);

            // "*" stops at "/", like in paths.scan: packages/a/Classes/Tests is not excluded
            self::assertSame([$root . '/packages/a/Tests', $root . '/packages/b'], $result);
        } finally {
            $this->removeDirectory($projectRoot);
        }
    }

    public function testGetResolvedExcludePathsForToolKeepsScanPathsMatchedByGlobEntries(): void
    {
        $projectRoot = $this->createComposerProject('vendor', ['vendor/cpsit/pkg/Classes', 'vendor/other/pkg']);
        $data = ['quality-tools' => ['paths' => ['exclude' => ['vendor/*']]]];

        try {
            $root = (string) realpath($projectRoot);
            $result = $this->pathResolutionService->getResolvedExcludePathsForTool($data, 'rector', $projectRoot, [$root . '/vendor/cpsit/pkg/Classes']);

            // vendor/cpsit contains the scan path and is dropped like a literal entry
            self::assertNotContains($root . '/vendor/cpsit', $result);
            self::assertContains($root . '/vendor/other', $result);
        } finally {
            $this->removeComposerProject($projectRoot);
        }
    }

    public function testGetResolvedExcludePathsForToolEscapesGlobCharactersInProjectRoot(): void
    {
        $projectRoot = sys_get_temp_dir() . '/qt-exclude-[x]-' . uniqid('', true);
        mkdir($projectRoot . '/packages/a/Tests', 0o777, true);
        mkdir($projectRoot . '/x/packages/b/Tests', 0o777, true);
        $data = ['quality-tools' => ['paths' => ['exclude' => ['packages/*/Tests']]]];

        try {
            $root = (string) realpath($projectRoot);
            $result = $this->pathResolutionService->getResolvedExcludePathsForTool($data, 'rector', $projectRoot, [$root . '/packages']);

            self::assertSame([$root . '/packages/a/Tests'], $result);
        } finally {
            $this->removeDirectory($projectRoot);
        }
    }

    /**
     * Create a project with composer.json, a valid vendor directory at the given
     * location and the given directories.
     *
     * @param list<string> $directories
     */
    private function createComposerProject(string $vendorDir, array $directories): string
    {
        VendorDirectoryDetector::clearCache();
        $projectRoot = $this->createProjectWithDirectories([...$directories, $vendorDir . '/composer']);
        file_put_contents($projectRoot . '/' . $vendorDir . '/autoload.php', "<?php\n");
        file_put_contents(
            $projectRoot . '/composer.json',
            json_encode(['name' => 'test/project', 'config' => ['vendor-dir' => $vendorDir]], \JSON_THROW_ON_ERROR),
        );

        return $projectRoot;
    }

    private function removeComposerProject(string $projectRoot): void
    {
        $this->removeDirectory($projectRoot);
        VendorDirectoryDetector::clearCache();
    }

    /**
     * @param list<string> $directories
     */
    private function createProjectWithDirectories(array $directories): string
    {
        $projectRoot = sys_get_temp_dir() . '/qt-exclude-paths-' . uniqid('', true);
        foreach ($directories as $directory) {
            mkdir($projectRoot . '/' . $directory, 0o777, true);
        }

        return $projectRoot;
    }

    private function removeDirectory(string $directory): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($directory);
    }
}
