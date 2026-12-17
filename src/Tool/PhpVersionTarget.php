<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tool;

/**
 * The PHP version a project targets, as configured in .quality-tools.yaml.
 *
 * The runners pass the configured version to the tool processes in an
 * environment variable; the shipped tool configurations read it from there.
 * It reads $_SERVER directly, because it runs inside the tool process (see ADR-0012).
 */
final readonly class PhpVersionTarget
{
    public const string ENVIRONMENT_VARIABLE = 'QT_PHP_VERSION';

    private const string VERSION_PATTERN = '/^(\d+)\.(\d+)(?:\.\d+)?$/';

    private function __construct(
        private int $major,
        private int $minor,
    ) {
    }

    public static function fromString(string $version): self
    {
        if (preg_match(self::VERSION_PATTERN, $version, $matches) !== 1) {
            throw new \InvalidArgumentException(\sprintf('Invalid PHP version "%s", expected e.g. "8.3".', $version));
        }

        return new self((int) $matches[1], (int) $matches[2]);
    }

    /**
     * Read the version set by the runner, falling back to the given default
     * when it is missing or invalid (e.g. when a tool is run directly).
     */
    public static function fromEnvironment(string $default): self
    {
        $value = $_SERVER[self::ENVIRONMENT_VARIABLE] ?? null;

        if (\is_string($value) && preg_match(self::VERSION_PATTERN, $value) === 1) {
            return self::fromString($value);
        }

        return self::fromString($default);
    }

    /**
     * Version id as used by PHP_VERSION_ID and Rector's PhpVersion constants, e.g. 80400.
     */
    public function toId(): int
    {
        return $this->major * 10000 + $this->minor * 100;
    }

    /**
     * Version constraint from the given minimum up to this version, e.g. "8.2.0-8.4.99".
     */
    public function constraintFrom(string $minimum): string
    {
        $upper = \sprintf('%d.%d.99', $this->major, $this->minor);
        $lower = version_compare($minimum, $upper, '>')
            ? \sprintf('%d.%d.0', $this->major, $this->minor)
            : $minimum;

        return $lower . '-' . $upper;
    }

    public function toString(): string
    {
        return \sprintf('%d.%d', $this->major, $this->minor);
    }
}
