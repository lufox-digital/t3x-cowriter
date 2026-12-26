<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace Netresearch\T3Cowriter\Tests\Unit\Domain\DTO;

use Netresearch\T3Cowriter\Domain\DTO\CompleteRequest;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;

#[CoversClass(CompleteRequest::class)]
#[AllowMockObjectsWithoutExpectations]
final class CompleteRequestTest extends TestCase
{
    #[Test]
    public function fromRequestExtractsPromptCorrectly(): void
    {
        $request = $this->createRequestWithJsonBody(['prompt' => 'Improve this text']);

        $dto = CompleteRequest::fromRequest($request);

        $this->assertSame('Improve this text', $dto->prompt);
        $this->assertNull($dto->configuration);
    }

    #[Test]
    public function fromRequestExtractsConfigurationIdentifier(): void
    {
        $request = $this->createRequestWithJsonBody([
            'prompt'        => 'Test',
            'configuration' => 'my-config',
        ]);

        $dto = CompleteRequest::fromRequest($request);

        $this->assertSame('my-config', $dto->configuration);
    }

    /**
     * The request keeps the whole prompt: no part of it selects something.
     */
    #[Test]
    #[DataProvider('promptWithAPrefixProvider')]
    public function fromRequestKeepsThePromptAsWritten(string $prompt): void
    {
        self::assertSame($prompt, CompleteRequest::fromRequest($this->createRequestWithJsonBody(['prompt' => $prompt]))->prompt);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function promptWithAPrefixProvider(): iterable
    {
        yield 'no prefix' => ['Just a regular prompt without prefix'];
        yield 'a model name after #cw:' => ['#cw:gpt-4o Improve this text'];
        yield 'only the prefix' => ['#cw:gpt-4o   '];
        yield 'spaces around the text' => ['  hello  '];
    }

    #[Test]
    public function isValidReturnsTrueForValidPrompt(): void
    {
        $dto = new CompleteRequest(
            prompt: 'Valid prompt',
            configuration: null,
        );

        $this->assertTrue($dto->isValid());
    }

    #[Test]
    public function isValidReturnsFalseForEmptyPrompt(): void
    {
        $dto = new CompleteRequest(
            prompt: '',
            configuration: null,
        );

        $this->assertFalse($dto->isValid());
    }

    #[Test]
    public function isValidReturnsFalseForWhitespaceOnlyPrompt(): void
    {
        $dto = new CompleteRequest(
            prompt: '   ',
            configuration: null,
        );

        $this->assertFalse($dto->isValid());
    }

    #[Test]
    #[DataProvider('nonStringPromptProvider')]
    public function fromRequestHandlesNonStringPromptValues(array $body, string $expectedPrompt): void
    {
        $request = $this->createRequestWithJsonBody($body);

        $dto = CompleteRequest::fromRequest($request);

        $this->assertSame($expectedPrompt, $dto->prompt);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function nonStringPromptProvider(): iterable
    {
        yield 'missing prompt' => [[], ''];
        yield 'null prompt' => [['prompt' => null], ''];
        yield 'integer prompt' => [['prompt' => 123], '123'];
        yield 'float prompt' => [['prompt' => 1.5], '1.5'];
        yield 'boolean true' => [['prompt' => true], '1'];
        yield 'boolean false' => [['prompt' => false], ''];
        yield 'array prompt' => [['prompt' => ['nested']], ''];
    }

    #[Test]
    public function isValidReturnsTrueForPromptAtExactMaxLength(): void
    {
        $maxLengthPrompt = str_repeat('a', 32768);
        $dto             = new CompleteRequest(
            prompt: $maxLengthPrompt,
            configuration: null,
        );

        $this->assertTrue($dto->isValid());
    }

    #[Test]
    public function isValidReturnsFalseForPromptExceedingMaxLength(): void
    {
        $tooLongPrompt = str_repeat('a', 32769);
        $dto           = new CompleteRequest(
            prompt: $tooLongPrompt,
            configuration: null,
        );

        $this->assertFalse($dto->isValid());
    }

    /**
     * The limit is about the text that is sent, spaces included.
     */
    #[Test]
    #[DataProvider('promptsMadeTooLongBySpaces')]
    public function isValidCountsTheSpacesAroundThePrompt(string $prompt): void
    {
        self::assertFalse(CompleteRequest::fromRequest($this->createRequestWithJsonBody(['prompt' => $prompt]))->isValid());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function promptsMadeTooLongBySpaces(): iterable
    {
        yield 'at the end' => [str_repeat('a', 32768) . ' '];
        yield 'at the start' => ["\n" . str_repeat('a', 32768)];
        yield 'a short text and many spaces' => ['#cw:gpt-4o Improve' . str_repeat(' ', 32768)];
    }

    #[Test]
    public function fromRequestUsesFormDataWhenNoJsonBody(): void
    {
        $bodyMock = $this->createMock(StreamInterface::class);
        $bodyMock->method('getContents')->willReturn('');

        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getBody')->willReturn($bodyMock);
        $request->method('getParsedBody')->willReturn([
            'prompt'        => 'From form data',
            'configuration' => 'form-config',
        ]);

        $dto = CompleteRequest::fromRequest($request);

        $this->assertSame('From form data', $dto->prompt);
        $this->assertSame('form-config', $dto->configuration);
    }

    // ===========================================
    // Cycle 32: Edge Case Coverage Tests
    // ===========================================

    #[Test]
    public function isValidHandlesUnicodeContentLength(): void
    {
        // Multi-byte characters: each emoji is 1 character but multiple bytes
        $maxLengthUnicode = str_repeat('🎉', 32768);
        $dto              = new CompleteRequest(
            prompt: $maxLengthUnicode,
            configuration: null,
        );

        $this->assertTrue($dto->isValid());

        $tooLongUnicode = str_repeat('🎉', 32769);
        $dto2           = new CompleteRequest(
            prompt: $tooLongUnicode,
            configuration: null,
        );

        $this->assertFalse($dto2->isValid());
    }

    #[Test]
    public function fromRequestWithNullParsedBodyAndEmptyJsonContents(): void
    {
        $bodyMock = $this->createMock(StreamInterface::class);
        $bodyMock->method('getContents')->willReturn('');

        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getBody')->willReturn($bodyMock);
        $request->method('getParsedBody')->willReturn(null);

        $dto = CompleteRequest::fromRequest($request);

        $this->assertSame('', $dto->prompt);
        $this->assertNull($dto->configuration);
    }

    #[Test]
    public function fromRequestWithNullParsedBodyAndInvalidJsonContents(): void
    {
        $bodyMock = $this->createMock(StreamInterface::class);
        $bodyMock->method('getContents')->willReturn('not json at all');

        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getBody')->willReturn($bodyMock);
        $request->method('getParsedBody')->willReturn(null);

        $dto = CompleteRequest::fromRequest($request);

        $this->assertSame('', $dto->prompt);
    }

    #[Test]
    public function fromRequestWithEmptyStringConfiguration(): void
    {
        $request = $this->createRequestWithJsonBody([
            'prompt'        => 'Test',
            'configuration' => '',
        ]);

        $dto = CompleteRequest::fromRequest($request);

        // Empty string configuration should be treated as null
        $this->assertNull($dto->configuration);
    }

    #[Test]
    public function fromRequestWithArrayConfiguration(): void
    {
        $request = $this->createRequestWithJsonBody([
            'prompt'        => 'Test',
            'configuration' => ['nested' => 'value'],
        ]);

        $dto = CompleteRequest::fromRequest($request);

        // Non-scalar configuration should be treated as null
        $this->assertNull($dto->configuration);
    }

    private function createRequestWithJsonBody(array $data): ServerRequestInterface
    {
        $bodyStub = $this->createStub(StreamInterface::class);
        $bodyStub->method('getContents')->willReturn(json_encode($data));

        $request = $this->createStub(ServerRequestInterface::class);
        $request->method('getBody')->willReturn($bodyStub);
        $request->method('getParsedBody')->willReturn(null);

        return $request;
    }
}
