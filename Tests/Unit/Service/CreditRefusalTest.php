<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace Netresearch\T3Cowriter\Tests\Unit\Service;

use Netresearch\NrLlm\Provider\Exception\FallbackChainExhaustedException;
use Netresearch\NrLlm\Provider\Exception\ProviderCreditExhaustedException;
use Netresearch\NrLlm\Provider\Exception\ProviderException;
use Netresearch\NrLlm\Specialized\Exception\ServiceQuotaExceededException;
use Netresearch\NrLlm\Specialized\Exception\ServiceUnavailableException;
use Netresearch\T3Cowriter\Service\BackendLabels;
use Netresearch\T3Cowriter\Service\CreditRefusal;
use Netresearch\T3Cowriter\Service\RateLimitResult;
use Netresearch\T3Cowriter\Tests\Support\UsedUpCreditFailure;
use Netresearch\T3Cowriter\Tests\Support\XliffLanguageServiceTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;

#[CoversClass(CreditRefusal::class)]
#[CoversClass(BackendLabels::class)]
#[CoversClass(RateLimitResult::class)]
final class CreditRefusalTest extends TestCase
{
    use XliffLanguageServiceTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useXliffLanguageService();
    }

    #[Test]
    #[DataProvider('failures')]
    public function usedUpCreditIsFoundWhereverItIs(Throwable $failure, bool $expected): void
    {
        self::assertSame($expected, CreditRefusal::isCauseOf($failure));
    }

    /**
     * @return iterable<string, array{Throwable, bool}>
     */
    public static function failures(): iterable
    {
        yield 'a provider names it' => [new UsedUpCreditFailure(), true];

        yield 'inside another exception' => [new RuntimeException('outer', 0, new UsedUpCreditFailure()), true];

        yield 'the first of a fallback chain' => [self::chain(new UsedUpCreditFailure(), new ProviderException('timeout')), true];

        yield 'a wrapped fallback chain' => [new RuntimeException('outer', 0, self::chain(new UsedUpCreditFailure(), new ProviderException('timeout'))), true];

        yield 'the image service names it' => [new ServiceQuotaExceededException('x', 'image', ['reason' => 'insufficient_quota']), true];

        yield 'the translator names it' => [new ServiceUnavailableException('x', 'translation', ['reason' => 'insufficient_quota']), true];

        yield 'too many requests' => [new UsedUpCreditFailure('rate_limit_exceeded'), false];

        yield 'too many image requests' => [ServiceQuotaExceededException::rateLimitExceeded('image'), false];

        yield 'a fallback chain without it' => [self::chain(new ProviderException('timeout')), false];

        yield 'the text alone' => [new RuntimeException('insufficient_quota'), false];
    }

    /** nr-llm's own exception, where the installed release has it. */
    #[Test]
    public function nrLlmsExceptionIsFound(): void
    {
        $class = ProviderCreditExhaustedException::class;
        if (!class_exists($class)) {
            self::markTestSkipped('The installed nr-llm has no exception for used-up credit (nr-llm ADR-339).');
        }

        $failure = new $class(402);
        self::assertInstanceOf(Throwable::class, $failure);

        self::assertTrue(CreditRefusal::isCauseOf($failure));
    }

    #[Test]
    public function theResponseIsA429WithTheFlagAndTheRateLimitHeaders(): void
    {
        $response = (new CreditRefusal())->response(new RateLimitResult(true, 20, 19, time() + 60));

        self::assertSame(429, $response->getStatusCode());
        self::assertSame('19', $response->getHeaderLine('X-RateLimit-Remaining'));
        self::assertSame([
            'success'         => false,
            'error'           => 'The credit for the AI service is used up, or a spending limit is reached. An administrator has to act.',
            'creditExhausted' => true,
        ], json_decode((string) $response->getBody(), true));
    }

    #[Test]
    public function theMessageIsInTheEditorsLanguage(): void
    {
        $this->useXliffLanguageService('de');

        self::assertSame(
            'Das Guthaben für den KI-Dienst ist aufgebraucht, oder ein Ausgabenlimit ist erreicht. Bitte wenden Sie sich an die Administration.',
            (new CreditRefusal())->payload()['error'],
        );
    }

    private static function chain(Throwable ...$errors): FallbackChainExhaustedException
    {
        return FallbackChainExhaustedException::fromAttempts(
            array_map(static fn (Throwable $error): array => ['configuration' => 'default', 'error' => $error], array_values($errors)),
        );
    }
}
