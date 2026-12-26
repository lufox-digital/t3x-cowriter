<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace Netresearch\T3Cowriter\Service\Vision;

use InvalidArgumentException;
use Netresearch\NrLlm\Service\Tool\Vision\ImageDownscalerInterface;
use RuntimeException;
use TYPO3\CMS\Core\Resource\Exception as ResourceException;
use TYPO3\CMS\Core\Resource\ResourceFactory;

/**
 * Reads the file of an image in the text, so that the model gets the image
 * itself: the address of a local file is relative, and a provider cannot
 * reach the files of an internal site.
 *
 * The client names the file by its uid. It is read only when the current
 * backend user may read it: TYPO3 applies the file mounts and permissions of
 * the user to the storage in a backend request. A file outside of a storage has
 * no permissions and is refused. The model gets a copy with at most
 * {@see self::MAX_EDGE} pixels on the longer side.
 *
 * @internal
 */
final readonly class ImageFileReader
{
    /**
     * Enough to describe an image; providers scale larger ones down.
     */
    public const MAX_EDGE = 1024;

    public function __construct(
        private ResourceFactory $resourceFactory,
        private ImageDownscalerInterface $downscaler,
    ) {}

    /**
     * @throws ImageFileException when the user may not read the file, or it is no usable image
     */
    public function dataUri(int $fileUid): string
    {
        try {
            $file = $this->resourceFactory->getFileObject($fileUid);
            // TYPO3 checks no permission for a file outside of a storage
            // (storage 0). The permission check looks for the file and marks it
            // as missing, but does not refuse to read a missing one.
            $readable = $file->getStorage()->getUid() > 0 && $file->checkActionPermission('read') && !$file->isMissing();
        } catch (ResourceException|RuntimeException|InvalidArgumentException) {
            // The last two: the storage of the file or its driver is gone.
            $readable = false;
        }

        if (!$readable) {
            throw ImageFileException::notReadable($fileUid);
        }

        return ($file->isImage() ? $this->downscaler->dataUri($file, self::MAX_EDGE) : null)
            ?? throw ImageFileException::notUsable($fileUid);
    }
}
