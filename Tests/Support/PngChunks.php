<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace Netresearch\T3Cowriter\Tests\Support;

/**
 * The parts of a PNG file: pixels, colours, and texts or Exif data.
 */
final class PngChunks
{
    /**
     * @return list<string>
     */
    public static function namesIn(string $png): array
    {
        $names = [];
        for ($offset = 8; $offset < strlen($png); $offset += 12 + hexdec(bin2hex(substr($png, $offset, 4)))) {
            $names[] = substr($png, $offset + 4, 4);
        }

        return $names;
    }
}
