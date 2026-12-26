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
     * A 2x1 PNG.
     */
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAIAAAABCAIAAAB7QOjdAAAADUlEQVR4nGP4zwAE/wEHAAH/4iOeWQAAAABJRU5ErkJggg==';

    private const IN_THE_MOUNT = 1;

    private const OUTSIDE_THE_MOUNT = 2;

    private const TEXT_FILE = 3;

    private const NOT_ON_DISK = 4;

    private const MARKED_MISSING = 5;

    private const NOT_AN_IMAGE_INSIDE = 6;

    private const OUTSIDE_OF_EVERY_STORAGE = 7;

    private const STORAGE_IS_GONE = 8;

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
        foreach (['user_upload/photo.png', 'internal/draft.png', 'user_upload/gone.png'] as $path) {
            file_put_contents($fileadmin . '/' . $path, base64_decode(self::PNG_BASE64, true));
        }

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
    public function anImageTheUserMayReadBecomesADataUri(int $userUid, int $fileUid): void
    {
        $this->setUpBackendUser($userUid);

        self::assertSame('data:image/png;base64,' . self::PNG_BASE64, $this->subject()->dataUri($fileUid));
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function usersWhoMayReadTheFile(): iterable
    {
        yield 'an editor, a file in the mount' => [2, self::IN_THE_MOUNT];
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

    private function subject(): ImageFileReader
    {
        return $this->get(ImageFileReader::class);
    }
}
