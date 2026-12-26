<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace Netresearch\T3Cowriter\Service\Vision;

use InvalidArgumentException;
use RuntimeException;
use Throwable;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\FileProcessingAspect;
use TYPO3\CMS\Core\Resource\Exception as ResourceException;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\ProcessedFile;
use TYPO3\CMS\Core\Resource\ResourceFactory;

/**
 * Reads the file of an image in the text, so that the model gets the image
 * itself: the address of a local file is relative, and a provider cannot
 * reach the files of an internal site.
 *
 * The client names the file by its uid. It is read only when the current
 * backend user may read it: TYPO3 applies the file mounts and permissions of
 * the user to the storage in a backend request. A file outside of a storage has
 * no permissions and is refused.
 *
 * The model gets a copy: a PNG with at most {@see self::MAX_EDGE} pixels on the
 * longer side and without the metadata of the file, which can hold the place
 * and time of a photo. The file itself never leaves the installation.
 *
 * @internal
 */
final readonly class ImageFileReader
{
    /**
     * Enough to describe an image; providers scale larger ones down.
     */
    public const MAX_EDGE = 1024;

    /**
     * An SVG or PDF file counts as an image in TYPO3 too, but is none to a model.
     */
    private const TYPES = ['image/png', 'image/jpeg', 'image/webp', 'image/gif', 'image/avif'];

    public function __construct(
        private ResourceFactory $resourceFactory,
        private Context $context,
    ) {}

    /**
     * @throws ImageFileException when the user may not read the file, or no copy of it can be sent
     */
    public function dataUri(int $fileUid): string
    {
        $file  = $this->readableFile($fileUid);
        $bytes = in_array($file->getMimeType(), self::TYPES, true) ? $this->copy($file) : '';

        // The copy is measured, whatever the image processing reported.
        $size = $bytes !== '' ? getimagesizefromstring($bytes) : false;
        if ($size === false || $size[2] !== IMAGETYPE_PNG || max($size[0], $size[1]) > self::MAX_EDGE) {
            throw ImageFileException::notUsable($fileUid);
        }

        return 'data:image/png;base64,' . base64_encode($bytes);
    }

    private function readableFile(int $fileUid): File
    {
        try {
            $file = $this->resourceFactory->getFileObject($fileUid);
            // TYPO3 checks no permission for a file outside of a storage
            // (storage 0). The permission check looks for the file and marks it
            // as missing, but does not refuse to read a missing one.
            if ($file->getStorage()->getUid() > 0 && $file->checkActionPermission('read') && !$file->isMissing()) {
                return $file;
            }
        } catch (ResourceException|RuntimeException|InvalidArgumentException) {
            // The last two: the storage of the file or its driver is gone.
        }

        throw ImageFileException::notReadable($fileUid);
    }

    /**
     * @return string the bytes of the copy, empty when TYPO3 cannot create one
     */
    private function copy(File $file): string
    {
        // In a backend request TYPO3 creates the copy only when a browser asks
        // for it, and nobody asks for this one.
        $previous = $this->context->hasAspect('fileProcessing') ? $this->context->getAspect('fileProcessing') : new FileProcessingAspect();
        $this->context->setAspect('fileProcessing', new FileProcessingAspect(false));

        try {
            $copy = $file->process(ProcessedFile::CONTEXT_IMAGECROPSCALEMASK, [
                'maxWidth'      => self::MAX_EDGE,
                'maxHeight'     => self::MAX_EDGE,
                'fileExtension' => 'png',
                // Removes the metadata. Without a parameter TYPO3 hands back a
                // small PNG file as it is.
                'additionalParameters' => '-strip',
            ]);

            return $copy->usesOriginalFile() ? '' : $copy->getContents();
        } catch (Throwable) {
            return '';
        } finally {
            $this->context->setAspect('fileProcessing', $previous);
        }
    }
}
