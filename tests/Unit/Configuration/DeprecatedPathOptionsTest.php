<?php

declare(strict_types=1);

namespace Cpsit\QualityTools\Tests\Unit\Configuration;

use Cpsit\QualityTools\Configuration\DeprecatedPathOptions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(DeprecatedPathOptions::class)]
final class DeprecatedPathOptionsTest extends TestCase
{
    #[Test]
    public function findMessagesReturnsNothingWithoutDeprecatedOptions(): void
    {
        $data = [
            'quality-tools' => [
                'paths' => ['scan' => ['packages/'], 'exclude' => ['var/']],
                'tools' => ['rector' => ['paths' => ['scan' => ['src/']]]],
            ],
        ];

        self::assertSame([], DeprecatedPathOptions::findMessages($data));
    }

    #[Test]
    public function findMessagesNamesEachDeprecatedOptionAndItsReplacement(): void
    {
        $data = [
            'quality-tools' => [
                'paths' => [
                    'additional' => ['src/'],
                    'exclude_patterns' => ['*.bak'],
                    'tool_overrides' => ['rector' => ['scan' => ['src/']]],
                ],
                'tools' => [
                    'phpstan' => ['paths' => ['additional' => ['lib/']]],
                    'rector' => ['enabled' => true],
                ],
            ],
        ];

        self::assertSame(
            [
                'Option "paths.additional" has no effect and is deprecated, use "paths.scan" instead. It will be removed in 15.0.',
                'Option "paths.exclude_patterns" has no effect and is deprecated, use "paths.exclude" instead. It will be removed in 15.0.',
                'Option "paths.tool_overrides" has no effect and is deprecated, use "tools.<tool>.paths" instead. It will be removed in 15.0.',
                'Option "tools.phpstan.paths.additional" has no effect and is deprecated, use "tools.phpstan.paths.scan" instead. It will be removed in 15.0.',
            ],
            DeprecatedPathOptions::findMessages($data),
        );
    }

    #[Test]
    public function findMessagesReportsAnEmptyDeprecatedList(): void
    {
        $data = ['quality-tools' => ['paths' => ['additional' => []]]];

        self::assertCount(1, DeprecatedPathOptions::findMessages($data));
    }
}
