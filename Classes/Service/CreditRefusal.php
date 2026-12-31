<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace Netresearch\T3Cowriter\Service;

use Netresearch\NrLlm\Provider\Exception\FallbackChainExhaustedException;
use Netresearch\NrLlm\Provider\Exception\ProviderException;
use Netresearch\NrLlm\Specialized\Exception\SpecializedServiceException;
use Throwable;
use TYPO3\CMS\Core\Http\JsonResponse;

/**
 * The answer to a call the provider refused because the credit of its account
 * is used up or a spending limit is reached (nr-llm ADR-339): HTTP 429 and a
 * message in the editor's language that an administrator has to act.
 *
 * 429, as for {@see BudgetRefusal}: the editor's client offers no "Open LLM
 * Settings" action for it. The flag tells the client that waiting does not help.
 *
 * The failure is read by its shape: nr-llm releases before ADR-339 have
 * neither the exception class nor a reason on the others.
 */
final readonly class CreditRefusal
{
    public const HTTP_STATUS = 429;

    private const REASON = 'insufficient_quota';

    public function __construct(
        private BackendLabels $labels = new BackendLabels(),
    ) {}

    /**
     * Whether used-up credit is behind a failure, also when another exception
     * wraps it or when it is one of several of a fallback chain.
     */
    public static function isCauseOf(Throwable $error): bool
    {
        for ($current = $error; $current instanceof Throwable; $current = $current->getPrevious()) {
            if (self::reasonOf($current) === self::REASON) {
                return true;
            }

            foreach ($current instanceof FallbackChainExhaustedException ? $current->getAttemptErrors() : [] as $attempt) {
                if (self::isCauseOf($attempt['error'])) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The answer to a failure used-up credit is behind; null for any other
     * failure, which the caller answers itself.
     */
    public function responseFor(Throwable $error, RateLimitResult $rateLimitResult): ?JsonResponse
    {
        return self::isCauseOf($error) ? $this->response($rateLimitResult) : null;
    }

    /**
     * The JSON body for a failure used-up credit is behind, for an event
     * stream; null for any other failure.
     *
     * @return array{success: false, error: string, creditExhausted: true}|null
     */
    public function payloadFor(Throwable $error): ?array
    {
        return self::isCauseOf($error) ? $this->payload() : null;
    }

    /**
     * The refusal as JSON response, with the rate-limit headers of the request.
     */
    public function response(RateLimitResult $rateLimitResult): JsonResponse
    {
        $response = new JsonResponse($this->payload(), self::HTTP_STATUS);
        foreach ($rateLimitResult->getHeaders() as $name => $value) {
            $response = $response->withAddedHeader($name, $value);
        }

        return $response;
    }

    /**
     * The JSON body of a refusal. `creditExhausted` tells the client that the
     * same request is refused until an administrator acts.
     *
     * @return array{success: false, error: string, creditExhausted: true}
     */
    public function payload(): array
    {
        return [
            'success'         => false,
            'error'           => $this->labels->get('error.creditExhausted'),
            'creditExhausted' => true,
        ];
    }

    private static function reasonOf(Throwable $error): mixed
    {
        if ($error instanceof SpecializedServiceException) {
            return $error->context['reason'] ?? null;
        }

        return $error instanceof ProviderException && method_exists($error, 'reason') ? $error->reason() : null;
    }
}
