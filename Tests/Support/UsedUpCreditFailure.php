<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace Netresearch\T3Cowriter\Tests\Support;

use Netresearch\NrLlm\Provider\Exception\ProviderException;

/**
 * A stand-in for nr-llm's ProviderCreditExhaustedException (nr-llm ADR-339),
 * which older nr-llm releases do not have: a provider failure that gives a
 * reason.
 */
final class UsedUpCreditFailure extends ProviderException
{
    public function __construct(private readonly string $reason = 'insufficient_quota')
    {
        parent::__construct('the provider refused the call', 402);
    }

    public function reason(): string
    {
        return $this->reason;
    }
}
