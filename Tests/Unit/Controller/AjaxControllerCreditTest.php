<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace Netresearch\T3Cowriter\Tests\Unit\Controller;

use Generator;
use Netresearch\NrLlm\Service\LlmServiceManagerInterface;
use Netresearch\NrLlm\Testing\FakeCompletionService;
use Netresearch\T3Cowriter\Controller\AjaxController;
use Netresearch\T3Cowriter\Service\CreditRefusal;
use Netresearch\T3Cowriter\Tests\Support\RecordingEventStream;
use Netresearch\T3Cowriter\Tests\Support\TaskRouteControllerTrait;
use Netresearch\T3Cowriter\Tests\Support\UsedUpCreditFailure;
use Netresearch\T3Cowriter\Tests\Support\XliffLanguageServiceTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;
use Throwable;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Http\Stream;

/**
 * Used-up credit of the provider account is answered with 429 and the sentence
 * that an administrator has to act, on every route of AjaxController that
 * calls the model.
 */
#[CoversClass(AjaxController::class)]
#[CoversClass(CreditRefusal::class)]
final class AjaxControllerCreditTest extends TestCase
{
    use TaskRouteControllerTrait;
    use XliffLanguageServiceTrait;

    private const PAYLOAD = [
        'success'         => false,
        'error'           => 'The credit for the AI service is used up, or a spending limit is reached. An administrator has to act.',
        'creditExhausted' => true,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->useXliffLanguageService();
    }

    /**
     * @param array<string, mixed> $body
     */
    #[Test]
    #[DataProvider('chatRoutes')]
    public function aChatCallWithoutCreditIsA429(string $action, array $body, Throwable $failure): void
    {
        $llm = $this->createStub(LlmServiceManagerInterface::class);
        $llm->method('chatWithConfiguration')->willThrowException($failure);

        $response = $this->taskRouteController($llm)->{$action}($this->request($body));

        self::assertSame(429, $response->getStatusCode());
        self::assertSame(self::PAYLOAD, $this->json($response));
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>, Throwable}>
     */
    public static function chatRoutes(): iterable
    {
        foreach (self::failures() as $kind => [$failure]) {
            yield 'chat, ' . $kind => ['chatAction', ['messages' => [['role' => 'user', 'content' => 'Hello']]], $failure];

            yield 'completion, ' . $kind => ['completeAction', ['prompt' => 'Write something'], $failure];

            yield 'task, ' . $kind => ['executeTaskAction', self::taskBody(), $failure];
        }
    }

    /**
     * @return iterable<string, array{Throwable}>
     */
    public static function failures(): iterable
    {
        yield 'a provider exception' => [new UsedUpCreditFailure()];

        yield 'inside another exception' => [new RuntimeException('wrapped', 0, new UsedUpCreditFailure())];
    }

    #[Test]
    #[DataProvider('failures')]
    public function aCompletionStreamWithoutCreditIsA429Event(Throwable $failure): void
    {
        $response = $this->taskRouteController($this->streamThatFails($failure))
            ->streamAction($this->request(['prompt' => 'Write something']));

        self::assertSame(429, $response->getStatusCode());
        self::assertSame(self::PAYLOAD, json_decode(substr((string) $response->getBody(), strlen('data: ')), true));
    }

    #[Test]
    #[DataProvider('failures')]
    public function aTaskStreamWithoutCreditEndsWithTheSentence(Throwable $failure): void
    {
        $stream = new RecordingEventStream();

        $this->taskRouteController($this->streamThatFails($failure), eventStream: $stream)
            ->executeTaskStreamAction($this->request(self::taskBody()));

        self::assertSame([self::PAYLOAD], $stream->events);
    }

    #[Test]
    public function aRequestForSeveralVersionsWithoutCreditIsA429(): void
    {
        $completion            = new FakeCompletionService();
        $completion->throwable = new UsedUpCreditFailure();

        $response = $this->taskRouteController($this->createStub(LlmServiceManagerInterface::class), completionService: $completion)
            ->executeTaskAction($this->request(['variants' => 2] + self::taskBody()));

        self::assertSame(429, $response->getStatusCode());
        self::assertSame(self::PAYLOAD, $this->json($response));
    }

    #[Test]
    public function tooManyRequestsStayAProviderError(): void
    {
        $llm = $this->createStub(LlmServiceManagerInterface::class);
        $llm->method('chatWithConfiguration')->willThrowException(new UsedUpCreditFailure('rate_limit_exceeded'));

        $response = $this->taskRouteController($llm)->executeTaskAction($this->request(self::taskBody()));

        self::assertSame(500, $response->getStatusCode());
        self::assertArrayNotHasKey('creditExhausted', $this->json($response));
    }

    private function streamThatFails(Throwable $failure): LlmServiceManagerInterface
    {
        $llm = $this->createStub(LlmServiceManagerInterface::class);
        $llm->method('streamChatWithConfiguration')->willReturnCallback(static function () use ($failure): Generator {
            yield ''; // a refusal raised while the stream is read
            throw $failure;
        });

        return $llm;
    }

    /**
     * @return array<string, mixed>
     */
    private static function taskBody(): array
    {
        return ['taskUid' => 1, 'context' => '<p>Some text</p>', 'contextType' => 'selection', 'instruction' => 'Shorten it'];
    }

    /**
     * @param array<string, mixed> $body
     */
    private function request(array $body): ServerRequestInterface
    {
        $stream = new Stream('php://temp', 'rw');
        $stream->write(json_encode($body, JSON_THROW_ON_ERROR));
        $stream->rewind();

        return (new ServerRequest('https://example.com/typo3/ajax/cowriter', 'POST'))
            ->withBody($stream)
            ->withParsedBody($body);
    }

    /**
     * @return array<string, mixed>
     */
    private function json(ResponseInterface $response): array
    {
        $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }
}
