<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace Netresearch\T3Cowriter\Tests\Functional\Vision;

use Netresearch\T3Cowriter\Controller\VisionController;
use Netresearch\T3Cowriter\Service\Vision\ImageFileException;
use Netresearch\T3Cowriter\Service\Vision\ImageFileReader;
use Netresearch\T3Cowriter\Tests\Support\PngChunks;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * An image file read through FAL as a real backend user: only a file in the
 * user's file mounts goes to the model, and only as an image.
 */
#[CoversClass(ImageFileReader::class)]
#[CoversClass(ImageFileException::class)]
final class ImageFileReaderTest extends FunctionalTestCase
{
    /**
     * A PNG of 8 x 8 pixels with an author, "TestCam", and a GPS position, as
     * texts and as Exif data. It needs no scaling, so TYPO3 would hand it back
     * as it is.
     */
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAgAAAAIAQMAAAD+wSzIAAAADnRFWHRBdXRob3IAVGVzdENhbZtjx9QAAAAxelRYdGV4aWY6R1BT'
        . 'TGF0aXR1ZGUAAHicMzXUN9QxMgARJoZG+oYGBgohqcUlzom5AEeFBju95cxGAAAABlBMVEUAAADIPCh8na8yAAAAAXRSTlMAQObY'
        . 'ZgAAAGBlWElmTU0AKgAAAAgAAgEPAAIAAAAIAAAAJoglAAQAAAABAAAALgAAAABUZXN0Q2FtAAACAAEAAgAAAAJOAAAAAAIABQAA'
        . 'AAMAAABIAAAAMwAAAAEAAAAUAAAAAQAAABgAAAABwvls/QAAAA9JREFUeNpjqGf4z8SAgAAUyAGLGkHxYAAAAABJRU5ErkJggg==';

    /**
     * A JPEG with the same Exif data.
     */
    private const JPEG_BASE64 = '/9j/4AAQSkZJRgABAQAAAQABAAD/4QBoRXhpZgAATU0AKgAAAAgAAgEPAAIAAAAIAAAAJoglAAQAAAABAAAALgAAAABUZXN0Q2Ft'
        . 'AAACAAEAAgAAAAJOAAAAAAIABQAAAAMAAABIAAAAMwAAAAEAAAAUAAAAAQAAABgAAAAB/9sAQwBQNzxGPDJQRkFGWlVQX3jIgnhu'
        . 'bnj1r7mRyP///////////////////////////////////////////////////8AACwgACAAIAQERAP/EABQAAQAAAAAAAAAAAAAA'
        . 'AAAAAAD/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAA/AD//2Q==';

    /**
     * A PNG of 2048 x 2 pixels.
     */
    private const WIDE_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAACAAAAAACAQAAAADk+wHxAAAAEklEQVR42mP8zzCyAdMI9z8DAAUjAQOp1K3SAAAAAElFTkSuQmCC';

    private const IN_THE_MOUNT = 1;

    private const OUTSIDE_THE_MOUNT = 2;

    private const TEXT_FILE = 3;

    private const NOT_ON_DISK = 4;

    private const MARKED_MISSING = 5;

    private const NOT_AN_IMAGE_INSIDE = 6;

    private const OUTSIDE_OF_EVERY_STORAGE = 7;

    private const STORAGE_IS_GONE = 8;

    private const JPEG_FILE = 9;

    private const WIDE_FILE = 10;

    protected array $coreExtensionsToLoad = ['rte_ckeditor'];

    protected array $testExtensionsToLoad = [
        'netresearch/nr-vault',
        'netresearch/nr-llm',
        'netresearch/t3-cowriter',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/../Image/Fixtures/storage_and_users.csv');
        $this->importCSVDataSet(__DIR__ . '/Fixtures/files.csv');

        $fileadmin = Environment::getPublicPath() . '/fileadmin';
        GeneralUtility::mkdir_deep($fileadmin . '/user_upload');
        GeneralUtility::mkdir_deep($fileadmin . '/internal');
        // The tests share the folder of the copies.
        GeneralUtility::rmdir($fileadmin . '/_processed_', true);
        foreach (['user_upload/photo.png', 'internal/draft.png', 'user_upload/gone.png'] as $path) {
            file_put_contents($fileadmin . '/' . $path, base64_decode(self::PNG_BASE64, true));
        }

        file_put_contents($fileadmin . '/user_upload/photo.jpg', base64_decode(self::JPEG_BASE64, true));
        file_put_contents($fileadmin . '/user_upload/wide.png', base64_decode(self::WIDE_PNG_BASE64, true));
        GeneralUtility::mkdir_deep(Environment::getPublicPath() . '/typo3temp');
        file_put_contents(Environment::getPublicPath() . '/typo3temp/outside.png', base64_decode(self::PNG_BASE64, true));
        file_put_contents($fileadmin . '/user_upload/notes.txt', 'Some notes.');
        file_put_contents($fileadmin . '/user_upload/fake.png', 'No image.');

        // Only for a backend request does TYPO3 apply the user's file mounts
        // and permissions to a storage (StoragePermissionsAspect).
        $GLOBALS['TYPO3_REQUEST'] = (new ServerRequest('https://example.com/typo3/ajax/cowriter/vision', 'POST'))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE);
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['TYPO3_REQUEST']);
        parent::tearDown();
    }

    #[Test]
    #[DataProvider('usersWhoMayReadTheFile')]
    public function anImageTheUserMayReadBecomesACopyWithoutMetadata(int $userUid, int $fileUid): void
    {
        $this->useTheImageProcessorOfThisMachine();
        $this->setUpBackendUser($userUid);

        $dataUri = $this->subject()->dataUri($fileUid);

        self::assertStringStartsWith('data:image/png;base64,', $dataUri);
        $copy = (string) base64_decode(substr($dataUri, 22), true);
        self::assertSame($fileUid === self::WIDE_FILE ? [1024, 1] : [8, 8], array_slice((array) getimagesizefromstring($copy), 0, 2));
        self::assertSame([], array_diff(PngChunks::namesIn($copy), ['IHDR', 'PLTE', 'tRNS', 'IDAT', 'IEND']));
    }

    /**
     * Without a copy nothing leaves: the original file is no replacement.
     */
    #[Test]
    #[DataProvider('usersWhoMayReadTheFile')]
    public function withoutImageProcessingNoImageIsSent(int $userUid, int $fileUid): void
    {
        $GLOBALS['TYPO3_CONF_VARS']['GFX']['processor_enabled'] = false;
        $this->setUpBackendUser($userUid);

        try {
            $this->subject()->dataUri($fileUid);
            self::fail('The file was sent.');
        } catch (ImageFileException $exception) {
            self::assertSame('error.vision.fileNotUsable', $exception->label);
        }
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function usersWhoMayReadTheFile(): iterable
    {
        yield 'an editor, a small PNG in the mount' => [2, self::IN_THE_MOUNT];
        yield 'an editor, a small JPEG in the mount' => [2, self::JPEG_FILE];
        yield 'an editor, a wide PNG in the mount' => [2, self::WIDE_FILE];
        yield 'an editor with a read-only mount' => [4, self::IN_THE_MOUNT];
        yield 'an administrator, a file outside every mount' => [9, self::OUTSIDE_THE_MOUNT];
    }

    /**
     * The answer is the same for a file the user may not read and for one
     * that does not exist: it does not tell which files there are.
     */
    #[Test]
    #[DataProvider('filesTheUserCannotRead')]
    public function aFileTheUserCannotReadIsRefused(int $userUid, int $fileUid): void
    {
        $this->setUpBackendUser($userUid);

        try {
            $this->subject()->dataUri($fileUid);
            self::fail('The file was read.');
        } catch (ImageFileException $exception) {
            self::assertSame('error.vision.fileNotReadable', $exception->label);
            self::assertSame(403, $exception->status);
        }
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function filesTheUserCannotRead(): iterable
    {
        yield 'outside the mount' => [2, self::OUTSIDE_THE_MOUNT];
        yield 'a user without a mount' => [3, self::IN_THE_MOUNT];
        yield 'no such file record' => [2, 404];
        yield 'a record whose file is gone' => [2, self::NOT_ON_DISK];
        yield 'a record marked as missing' => [2, self::MARKED_MISSING];
        yield 'an administrator, no such file record' => [9, 404];
        // TYPO3 checks no permission for a file outside of a storage.
        yield 'a file outside of every storage' => [2, self::OUTSIDE_OF_EVERY_STORAGE];
        yield 'a user without a mount, a file outside of every storage' => [3, self::OUTSIDE_OF_EVERY_STORAGE];
        yield 'an administrator, a file outside of every storage' => [9, self::OUTSIDE_OF_EVERY_STORAGE];
        yield 'a file whose storage is gone' => [2, self::STORAGE_IS_GONE];
        yield 'an administrator, a file whose storage is gone' => [9, self::STORAGE_IS_GONE];
    }

    #[Test]
    #[DataProvider('filesThatAreNoImage')]
    public function aFileThatIsNoImageIsRefused(int $fileUid): void
    {
        $this->setUpBackendUser(2);

        try {
            $this->subject()->dataUri($fileUid);
            self::fail('The file was read.');
        } catch (ImageFileException $exception) {
            self::assertSame('error.vision.fileNotUsable', $exception->label);
            self::assertSame(422, $exception->status);
        }
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function filesThatAreNoImage(): iterable
    {
        yield 'a text file' => [self::TEXT_FILE];
        yield 'a text with the name of an image' => [self::NOT_AN_IMAGE_INSIDE];
    }

    #[Test]
    public function theContainerWiresTheReaderIntoTheController(): void
    {
        self::assertInstanceOf(VisionController::class, $this->get(VisionController::class));
    }

    private function useTheImageProcessorOfThisMachine(): void
    {
        foreach (['GraphicsMagick' => 'gm', 'ImageMagick' => 'convert'] as $processor => $program) {
            if (is_executable('/usr/bin/' . $program)) {
                $GLOBALS['TYPO3_CONF_VARS']['GFX']['processor_enabled'] = true;
                $GLOBALS['TYPO3_CONF_VARS']['GFX']['processor']         = $processor;
                $GLOBALS['TYPO3_CONF_VARS']['GFX']['processor_path']    = '/usr/bin/';

                return;
            }
        }

        // Set by the input image-processor of the shared ci.yml.
        if (getenv('CI_IMAGE_PROCESSOR') === 'true') {
            self::fail('This job promises an image processor, and neither GraphicsMagick nor ImageMagick is in /usr/bin.');
        }

        self::markTestSkipped('Neither GraphicsMagick nor ImageMagick is installed.');
    }

    private function subject(): ImageFileReader
    {
        return $this->get(ImageFileReader::class);
    }
}
