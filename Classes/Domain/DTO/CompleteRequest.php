<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace Netresearch\T3Cowriter\Domain\DTO;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Request DTO for completion AJAX endpoint.
 *
 * Parses and validates incoming requests.
 *
 * @internal
 */
final readonly class CompleteRequest
{
    /**
     * Maximum allowed prompt length in characters.
     * Prevents denial-of-wallet attacks and excessive token consumption.
     * 32KB is generous for most use cases while providing a safety limit.
     */
    private const MAX_PROMPT_LENGTH = 32768;

    public function __construct(
        public string $prompt,
        public ?string $configuration,
    ) {}

    /**
     * Create request DTO from PSR-7 request.
     *
     * Supports both JSON body and form data.
     */
    public static function fromRequest(ServerRequestInterface $request): self
    {
        $body = $request->getParsedBody();

        // Handle JSON body (from getContents) or parsed form data.
        // Note: json_decode() intentionally used without JSON_THROW_ON_ERROR here —
        // invalid JSON silently returns null, which is handled by the is_array() check below.
        // This avoids coupling the DTO factory to exception handling; the caller (AjaxController)
        // already validates JSON with JSON_THROW_ON_ERROR before reaching this method.
        if ($body === null) {
            $contents = $request->getBody()->getContents();
            if ($contents !== '') {
                /** @var array<string, mixed>|null $decoded */
                $decoded = json_decode($contents, true);
                $body    = is_array($decoded) ? $decoded : [];
            }
        }

        /** @var array<string, mixed> $data */
        $data = is_array($body) ? $body : [];

        return new self(
            prompt: self::extractString($data, 'prompt'),
            configuration: self::extractNullableString($data, 'configuration'),
        );
    }

    /**
     * Check if the request is valid (has non-empty prompt within length limits).
     */
    public function isValid(): bool
    {
        $trimmed = trim($this->prompt);

        return $trimmed !== '' && mb_strlen($trimmed, 'UTF-8') <= self::MAX_PROMPT_LENGTH;
    }

    /**
     * Extract string value from data array with type safety.
     *
     * @param array<string, mixed> $data
     */
    private static function extractString(array $data, string $key): string
    {
        $value = $data[$key] ?? '';

        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * Extract nullable string value from data array with type safety.
     *
     * @param array<string, mixed> $data
     */
    private static function extractNullableString(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;
        if ($value === null || $value === '') {
            return null;
        }

        return is_scalar($value) ? (string) $value : null;
    }
}
