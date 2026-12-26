<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace Netresearch\T3Cowriter\Service\Vision;

use RuntimeException;

/**
 * An image file does not go to the model: the user may not read it, it does
 * not exist, or it is no image a model accepts.
 *
 * @internal
 */
final class ImageFileException extends RuntimeException
{
    /**
     * @param string $label  key of the editor-facing text in locallang_be.xlf
     * @param int    $status HTTP status of the refusal
     */
    private function __construct(
        public readonly string $label,
        public readonly int $status,
        string $message,
    ) {
        parent::__construct($message, 1798300001);
    }

    /**
     * One answer for a missing file and for one the user may not read, so
     * that it does not tell which files exist.
     */
    public static function notReadable(int $fileUid): self
    {
        return new self('error.vision.fileNotReadable', 403, sprintf('The file %d does not exist or may not be read.', $fileUid));
    }

    public static function notUsable(int $fileUid): self
    {
        return new self('error.vision.fileNotUsable', 422, sprintf('The file %d is no image that can be sent to a model.', $fileUid));
    }
}
