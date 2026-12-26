<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace Netresearch\T3Cowriter\Tests\Unit\Controller;

use Netresearch\NrLlm\Domain\DTO\BudgetCheckResult;
use Netresearch\NrLlm\Domain\Model\UsageStatistics;
use Netresearch\NrLlm\Domain\Model\VisionResponse;
use Netresearch\NrLlm\Exception\BudgetExceededException;
use Netresearch\NrLlm\Exception\GuardrailViolationException;
use Netresearch\NrLlm\Service\Feature\VisionServiceInterface;
use Netresearch\NrLlm\Service\Option\VisionOptions;
use Netresearch\NrLlm\Service\Tool\Vision\ImageDownscalerInterface;
use Netresearch\T3Cowriter\Controller\VisionController;
use Netresearch\T3Cowriter\Service\RateLimiterInterface;
use Netresearch\T3Cowriter\Service\RateLimitResult;
use Netresearch\T3Cowriter\Service\Vision\AltTextPrompt;
use Netresearch\T3Cowriter\Service\Vision\ImageFileException;
use Netresearch\T3Cowriter\Service\Vision\ImageFileReader;
use Netresearch\T3Cowriter\Service\Vision\RecordLanguageResolverInterface;
use Netresearch\T3Cowriter\Tests\Support\XliffLanguageServiceTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Log\NullLogger;
use RuntimeException;
use stdClass;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Resource\Exception\FileDoesNotExistException;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Resource\ResourceStorage;

#[CoversClass(VisionController::class)]
#[CoversClass(ImageFileReader::class)]
#[CoversClass(ImageFileException::class)]
final class VisionControllerTest extends TestCase
{
    use XliffLanguageServiceTrait;

    private VisionServiceInterface&Stub $visionServiceStub;

    private RateLimiterInterface&Stub $rateLimiterStub;

    private VisionController $subject;

    private Context&Stub $contextStub;

    protected function setUp(): void
    {
        $this->useXliffLanguageService();
        $this->visionServiceStub = $this->createStub(VisionServiceInterface::class);
        $this->rateLimiterStub   = $this->createStub(RateLimiterInterface::class);
        $this->contextStub       = $this->createStub(Context::class);

        $this->contextStub->method('getPropertyFromAspect')
            ->willReturn(1);

        $this->subject = $this->controller(null, null);
    }

    #[Test]
    public function analyzeActionSendsTheConfiguredInstructionInTheRecordsLanguage(): void
    {
        $this->rateLimiterStub->method('checkLimit')
            ->willReturn(new RateLimitResult(true, 20, 19, time() + 60));

        $captured         = new stdClass();
        $captured->prompt = null;
        $this->visionServiceStub->method('analyzeImageFull')
            ->willReturnCallback(
                static function (string $url, string $prompt) use ($captured): VisionResponse {
                    $captured->prompt = $prompt;

                    return new VisionResponse(description: 'Eine Katze', model: 'gpt-4o', usage: new UsageStatistics(1, 1, 2), confidence: 0.9);
                },
            );

        $subject = $this->controller('Describe the image for a museum catalogue.', 'German (Germany)');
        $subject->analyzeAction($this->createJsonRequest([
            'imageUrl'      => 'https://example.com/cat.jpg',
            'recordContext' => ['table' => 'tt_content', 'uid' => 11, 'field' => 'bodytext'],
        ]));

        self::assertSame("Describe the image for a museum catalogue.\n\nAnswer in German (Germany).", $captured->prompt);
    }

    #[Test]
    public function analyzeActionSendsTheBuiltInInstructionWithoutSettingOrRecord(): void
    {
        $this->rateLimiterStub->method('checkLimit')
            ->willReturn(new RateLimitResult(true, 20, 19, time() + 60));

        $captured         = new stdClass();
        $captured->prompt = null;
        $this->visionServiceStub->method('analyzeImageFull')
            ->willReturnCallback(
                static function (string $url, string $prompt) use ($captured): VisionResponse {
                    $captured->prompt = $prompt;

                    return new VisionResponse(description: 'A cat', model: 'gpt-4o', usage: new UsageStatistics(1, 1, 2), confidence: 0.9);
                },
            );

        $this->subject->analyzeAction($this->createJsonRequest(['imageUrl' => 'https://example.com/cat.jpg']));

        self::assertSame(AltTextPrompt::DEFAULT_INSTRUCTION, $captured->prompt);
    }

    /**
     * The image of rte-ckeditor-image comes with a relative address and the
     * uid of its file: the model gets the file, never the address.
     */
    #[Test]
    #[DataProvider('imageUrlsBesideAFile')]
    public function analyzeActionSendsTheFileInsteadOfTheAddress(array $body): void
    {
        $this->rateLimiterStub->method('checkLimit')->willReturn(new RateLimitResult(true, 20, 19, time() + 60));
        $service = $this->createMock(VisionServiceInterface::class);
        $service->expects(self::once())
            ->method('analyzeImageFull')
            ->with('data:image/png;base64,QUJD 1024')
            ->willReturn(new VisionResponse(description: 'A lighthouse', model: 'gpt-4o', usage: new UsageStatistics(1, 1, 2), confidence: 0.9));

        $response = $this->controller(null, null, $service, $this->fileReader('data:image/png;base64,QUJD'))
            ->analyzeAction($this->createJsonRequest(['fileUid' => 42, ...$body]));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('A lighthouse', json_decode((string) $response->getBody(), true)['altText']);
    }

    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function imageUrlsBesideAFile(): iterable
    {
        yield 'relative' => [['imageUrl' => '/fileadmin/tour/lighthouse.png']];
        yield 'absolute' => [['imageUrl' => 'https://example.com/other.png']];
        yield 'none' => [[]];
    }

    /**
     * A refused file ends the request: the address the client sent beside it
     * is no second way to the image.
     */
    #[Test]
    #[DataProvider('refusedFiles')]
    public function analyzeActionRefusesAFileThatCannotBeSent(string $reader, int $status, string $error): void
    {
        $this->rateLimiterStub->method('checkLimit')->willReturn(new RateLimitResult(true, 20, 19, time() + 60));
        $service = $this->createMock(VisionServiceInterface::class);
        $service->expects(self::never())->method('analyzeImageFull');

        $response = $this->controller(null, null, $service, match ($reader) {
            'denied'  => $this->fileReader('data:image/png;base64,QUJD', readable: false),
            'gone'    => $this->fileReader('data:image/png;base64,QUJD', missing: true),
            'unknown' => $this->fileReader(null, exists: false),
            'other'   => $this->fileReader('data:image/png;base64,QUJD', image: false),
            default   => $this->fileReader(null),
        })->analyzeAction($this->createJsonRequest(['fileUid' => 42, 'imageUrl' => 'https://example.com/other.png']));

        self::assertSame($status, $response->getStatusCode());
        self::assertSame('19', $response->getHeaderLine('X-RateLimit-Remaining'));
        $data = json_decode((string) $response->getBody(), true);
        self::assertFalse($data['success']);
        self::assertStringStartsWith($error, $data['error']);
    }

    /**
     * @return iterable<string, array{string, int, string}>
     */
    public static function refusedFiles(): iterable
    {
        yield 'no permission' => ['denied', 403, 'The image file cannot be read.'];
        yield 'missing on the disk' => ['gone', 403, 'The image file cannot be read.'];
        yield 'no such file' => ['unknown', 403, 'The image file cannot be read.'];
        yield 'no image' => ['other', 422, 'This image cannot be sent to the model.'];
        yield 'cannot be scaled' => ['unscalable', 422, 'This image cannot be sent to the model.'];
    }

    private function fileReader(?string $dataUri, bool $exists = true, bool $readable = true, bool $missing = false, bool $image = true): ImageFileReader
    {
        $file = $this->createStub(File::class);
        $file->method('checkActionPermission')->willReturn($readable);
        $file->method('isMissing')->willReturn($missing);
        $file->method('isImage')->willReturn($image);
        $storage = $this->createStub(ResourceStorage::class);
        $storage->method('getUid')->willReturn(1);
        $file->method('getStorage')->willReturn($storage);
        $factory = $this->createStub(ResourceFactory::class);
        if ($exists) {
            $factory->method('getFileObject')->willReturn($file);
        } else {
            $factory->method('getFileObject')->willThrowException(new FileDoesNotExistException('No file found for given UID: 42', 1317178604));
        }

        $downscaler = $this->createStub(ImageDownscalerInterface::class);
        // The bound of the copy goes along, so that a test can see it.
        $downscaler->method('dataUri')->willReturnCallback(
            static fn (File $file, int $maxEdge): ?string => $dataUri === null ? null : $dataUri . ' ' . $maxEdge,
        );

        return new ImageFileReader($factory, $downscaler);
    }

    private function controller(
        ?string $configuredPrompt,
        ?string $languageName,
        ?VisionServiceInterface $visionService = null,
        ?ImageFileReader $imageFileReader = null,
    ): VisionController {
        $extensionConfiguration = $this->createStub(ExtensionConfiguration::class);
        $extensionConfiguration->method('get')->willReturn($configuredPrompt);
        $languageResolver = $this->createStub(RecordLanguageResolverInterface::class);
        $languageResolver->method('languageName')->willReturn($languageName);

        return new VisionController(
            $visionService ?? $this->visionServiceStub,
            $this->rateLimiterStub,
            $this->contextStub,
            new NullLogger(),
            new AltTextPrompt($extensionConfiguration, $languageResolver),
            $imageFileReader ?? $this->fileReader(null, exists: false),
        );
    }

    #[Test]
    public function analyzeActionReturnsAltText(): void
    {
        $this->rateLimiterStub->method('checkLimit')
            ->willReturn(new RateLimitResult(true, 20, 19, time() + 60));

        $visionResponse = new VisionResponse(
            description: 'A cat sitting on a mat',
            model: 'gpt-4o',
            usage: new UsageStatistics(100, 50, 150),
            confidence: 0.95,
        );

        $this->visionServiceStub->method('analyzeImageFull')
            ->willReturn($visionResponse);

        $request  = $this->createJsonRequest(['imageUrl' => 'https://example.com/cat.jpg']);
        $response = $this->subject->analyzeAction($request);

        self::assertSame(200, $response->getStatusCode());
        $data = json_decode((string) $response->getBody(), true);
        self::assertTrue($data['success']);
        self::assertSame('A cat sitting on a mat', $data['altText']);
        self::assertSame('gpt-4o', $data['model']);
        self::assertSame(0.95, $data['confidence']);
        self::assertArrayHasKey('usage', $data);
        self::assertSame(100, $data['usage']['promptTokens']);
        self::assertSame(50, $data['usage']['completionTokens']);
        self::assertSame(150, $data['usage']['totalTokens']);
        self::assertSame('20', $response->getHeaderLine('X-RateLimit-Limit'));
        self::assertSame('19', $response->getHeaderLine('X-RateLimit-Remaining'));
    }

    #[Test]
    public function analyzeActionNamesThisExtensionAndOperationAsCallerSource(): void
    {
        $this->rateLimiterStub->method('checkLimit')
            ->willReturn(new RateLimitResult(true, 20, 19, time() + 60));

        $captured          = new stdClass();
        $captured->options = null;

        $this->visionServiceStub->method('analyzeImageFull')
            ->willReturnCallback(
                static function (string $url, string $prompt, ?VisionOptions $options = null) use ($captured): VisionResponse {
                    $captured->options = $options;

                    return new VisionResponse(
                        description: 'A cat',
                        model: 'gpt-4o',
                        usage: new UsageStatistics(1, 1, 2),
                        confidence: 0.9,
                    );
                },
            );

        $this->subject->analyzeAction($this->createJsonRequest(['imageUrl' => 'https://example.com/cat.jpg']));

        self::assertInstanceOf(VisionOptions::class, $captured->options);
        self::assertSame('t3_cowriter', $captured->options->getCallerSourceExtension());
        self::assertSame('altText', $captured->options->getCallerSourceOperation());
    }

    #[Test]
    public function analyzeActionReturns400ForMissingImageUrl(): void
    {
        $this->rateLimiterStub->method('checkLimit')
            ->willReturn(new RateLimitResult(true, 20, 19, time() + 60));

        $request  = $this->createJsonRequest([]);
        $response = $this->subject->analyzeAction($request);

        self::assertSame(400, $response->getStatusCode());
        $data = json_decode((string) $response->getBody(), true);
        self::assertFalse($data['success']);
        self::assertStringContainsString('Missing', $data['error']);
        self::assertSame('20', $response->getHeaderLine('X-RateLimit-Limit'));
        self::assertSame('19', $response->getHeaderLine('X-RateLimit-Remaining'));
    }

    #[Test]
    public function analyzeActionReturns429WithHeadersWhenRateLimited(): void
    {
        $resetTime = time() + 60;
        $this->rateLimiterStub->method('checkLimit')
            ->willReturn(new RateLimitResult(false, 20, 0, $resetTime));

        $request  = $this->createJsonRequest(['imageUrl' => 'https://example.com/image.jpg']);
        $response = $this->subject->analyzeAction($request);

        self::assertSame(429, $response->getStatusCode());
        $data = json_decode((string) $response->getBody(), true);
        self::assertFalse($data['success']);
        self::assertArrayHasKey('error', $data);
        self::assertSame('20', $response->getHeaderLine('X-RateLimit-Limit'));
        self::assertSame('0', $response->getHeaderLine('X-RateLimit-Remaining'));
        self::assertNotEmpty($response->getHeaderLine('Retry-After'));
    }

    #[Test]
    public function analyzeActionReturns400ForInvalidJson(): void
    {
        $this->rateLimiterStub->method('checkLimit')
            ->willReturn(new RateLimitResult(true, 20, 19, time() + 60));

        $request  = $this->createRawRequest('not valid json{');
        $response = $this->subject->analyzeAction($request);

        self::assertSame(400, $response->getStatusCode());
        $data = json_decode((string) $response->getBody(), true);
        self::assertFalse($data['success']);
        self::assertStringContainsString('Invalid JSON', $data['error']);
        self::assertSame('20', $response->getHeaderLine('X-RateLimit-Limit'));
        self::assertSame('19', $response->getHeaderLine('X-RateLimit-Remaining'));
    }

    #[Test]
    public function analyzeActionReturns400ForExcessiveFieldLength(): void
    {
        $this->rateLimiterStub->method('checkLimit')
            ->willReturn(new RateLimitResult(true, 20, 19, time() + 60));

        $longUrl  = 'https://example.com/' . str_repeat('a', 40000);
        $request  = $this->createJsonRequest(['imageUrl' => $longUrl]);
        $response = $this->subject->analyzeAction($request);

        self::assertSame(400, $response->getStatusCode());
        $data = json_decode((string) $response->getBody(), true);
        self::assertFalse($data['success']);
        self::assertStringContainsString('maximum length', $data['error']);
    }

    #[Test]
    public function aRefusedAnalysisIsA429NamingTheLimit(): void
    {
        $this->rateLimiterStub->method('checkLimit')
            ->willReturn(new RateLimitResult(true, 20, 19, time() + 60));
        $this->visionServiceStub->method('analyzeImageFull')->willThrowException(new BudgetExceededException(
            BudgetCheckResult::denied(BudgetCheckResult::LIMIT_DAILY_COST, 1.0, 1.0),
        ));

        $response = $this->subject->analyzeAction($this->createJsonRequest(['imageUrl' => 'https://example.com/a.png']));

        self::assertSame(429, $response->getStatusCode());
        $data = json_decode((string) $response->getBody(), true);
        self::assertSame('The request was refused. This limit is used up: your daily cost.', $data['error']);
        self::assertTrue($data['budgetExceeded']);
        self::assertSame('19', $response->getHeaderLine('X-RateLimit-Remaining'));
    }

    #[Test]
    public function aGuardrailStopShowsItsReason(): void
    {
        $this->rateLimiterStub->method('checkLimit')
            ->willReturn(new RateLimitResult(true, 20, 19, time() + 60));
        $this->visionServiceStub->method('analyzeImageFull')
            ->willThrowException(new GuardrailViolationException('Guardrail', 'Es enthält Rabatt.'));

        $response = $this->subject->analyzeAction($this->createJsonRequest(['imageUrl' => 'https://example.com/image.jpg']));

        $data = json_decode((string) $response->getBody(), true);
        self::assertSame('Es enthält Rabatt.', $data['error']);
    }

    #[Test]
    public function analyzeActionReturns500OnServiceError(): void
    {
        $this->rateLimiterStub->method('checkLimit')
            ->willReturn(new RateLimitResult(true, 20, 19, time() + 60));

        $this->visionServiceStub->method('analyzeImageFull')
            ->willThrowException(new RuntimeException('API error'));

        $request  = $this->createJsonRequest(['imageUrl' => 'https://example.com/image.jpg']);
        $response = $this->subject->analyzeAction($request);

        self::assertSame(500, $response->getStatusCode());
        $data = json_decode((string) $response->getBody(), true);
        self::assertFalse($data['success']);
        self::assertArrayHasKey('error', $data);
        self::assertStringContainsString('failed', $data['error']);
        self::assertSame('20', $response->getHeaderLine('X-RateLimit-Limit'));
        self::assertSame('19', $response->getHeaderLine('X-RateLimit-Remaining'));
    }

    /**
     * @param array<string, mixed> $body
     */
    private function createJsonRequest(array $body): ServerRequestInterface&Stub
    {
        return $this->createRawRequest(json_encode($body, JSON_THROW_ON_ERROR));
    }

    private function createRawRequest(string $rawBody): ServerRequestInterface&Stub
    {
        $stream = $this->createStub(StreamInterface::class);
        $stream->method('__toString')->willReturn($rawBody);

        $request = $this->createStub(ServerRequestInterface::class);
        $request->method('getBody')->willReturn($stream);

        return $request;
    }
}
