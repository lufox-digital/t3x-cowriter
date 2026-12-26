<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace Netresearch\T3Cowriter\Tests\Unit\Localization;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * TYPO3 splits the comment of a setting at every semicolon and ignores the
 * parts without a known key. A semicolon in a description therefore hides the
 * rest of the text from the administrator.
 */
#[CoversNothing]
final class ExtensionConfigurationLabelTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function settingComments(): iterable
    {
        $lines = file(__DIR__ . '/../../../ext_conf_template.txt', FILE_IGNORE_NEW_LINES);
        self::assertIsArray($lines);

        foreach ($lines as $index => $line) {
            if (str_starts_with($line, '# cat=')) {
                yield 'line ' . ($index + 1) => [$line];
            }
        }
    }

    #[Test]
    #[DataProvider('settingComments')]
    public function theDescriptionIsShownInFull(string $comment): void
    {
        $keys = array_map(
            static fn (string $part): string => trim(explode('=', $part, 2)[0]),
            explode(';', ltrim($comment, '# ')),
        );

        self::assertSame(['cat', 'type', 'label'], $keys);
    }
}
