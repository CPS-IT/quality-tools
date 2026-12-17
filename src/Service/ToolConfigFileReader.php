<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Service;

use Symfony\Component\Filesystem\Path;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Reads settings from the configuration files of the tools (not from
 * .quality-tools.yaml), so that the runners do not read files themselves.
 */
final class ToolConfigFileReader
{
    /** File patterns of the shipped TypoScript Lint configuration, used if a configuration cannot be parsed */
    private const array DEFAULT_TYPOSCRIPT_FILE_PATTERNS = ['*.typoscript', '*.tsconfig'];

    private const string TYPOSCRIPT_FILE_PATTERNS = 'filePatterns';
    private const string PHPSTAN_PATHS = 'paths';

    /**
     * parameters.paths read from a PHPStan configuration, keyed by config path
     * and project root, so that "dump-parameters" runs once per configuration.
     *
     * @var array<string, list<string>>
     */
    private array $phpStanPaths = [];

    public function __construct(
        private readonly ProcessExecutor $processExecutor,
        private readonly ProjectEnvironment $projectEnv,
    ) {
    }

    /**
     * filePatterns of a TypoScript Lint configuration. A configuration that
     * cannot be parsed falls back to the default file patterns; typoscript-lint
     * then reports the parse error itself.
     *
     * @return list<string> Empty if the file does not exist
     */
    public function readTypoScriptFilePatterns(string $configPath): array
    {
        if (!is_file($configPath)) {
            return [];
        }

        try {
            $config = Yaml::parseFile($configPath);
        } catch (ParseException) {
            return self::DEFAULT_TYPOSCRIPT_FILE_PATTERNS;
        }

        $patterns = \is_array($config) && \is_array($config[self::TYPOSCRIPT_FILE_PATTERNS] ?? null)
            ? $config[self::TYPOSCRIPT_FILE_PATTERNS]
            : [];

        return array_values(array_filter($patterns, \is_string(...)));
    }

    /**
     * parameters.paths of a PHPStan configuration as PHPStan resolves them,
     * including includes and placeholders such as %currentWorkingDirectory%.
     * Relative paths are made absolute against the project root.
     *
     * @return list<string> Empty if the parameters cannot be read
     */
    public function readPhpStanPaths(string $configPath, string $projectRoot): array
    {
        $cacheKey = $configPath . "\0" . $projectRoot;

        return $this->phpStanPaths[$cacheKey] ??= $this->dumpPhpStanPaths($configPath, $projectRoot);
    }

    /**
     * @return list<string>
     */
    private function dumpPhpStanPaths(string $configPath, string $projectRoot): array
    {
        $output = $this->processExecutor->executeAndCapture(
            [
                $this->projectEnv->getVendorBinPath() . '/phpstan',
                'dump-parameters',
                '--configuration=' . $configPath,
                '--json',
            ],
            $projectRoot,
            $_SERVER,
        );
        if ($output === null) {
            return [];
        }

        $parameters = json_decode($output, true);
        if (!\is_array($parameters) || !\is_array($parameters[self::PHPSTAN_PATHS] ?? null)) {
            return [];
        }

        $paths = [];
        foreach ($parameters[self::PHPSTAN_PATHS] as $path) {
            if (\is_string($path) && $path !== '') {
                $paths[] = Path::isAbsolute($path) ? $path : Path::makeAbsolute($path, $projectRoot);
            }
        }

        return $paths;
    }
}
