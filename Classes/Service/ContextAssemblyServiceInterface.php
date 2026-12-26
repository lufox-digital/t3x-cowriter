<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace Netresearch\T3Cowriter\Service;

/**
 * Interface for context assembly services.
 */
interface ContextAssemblyServiceInterface
{
    /**
     * Get a lightweight context summary (word count, element count).
     *
     * @return array{summary: string, wordCount: int}
     */
    public function getContextSummary(string $table, int $uid, string $field, string $scope): array;

    /**
     * Assemble the full context text for LLM consumption.
     *
     * @param list<array{pid: int, relation: string}> $referencePages
     */
    public function assembleContext(
        string $table,
        int $uid,
        string $field,
        string $scope,
        array $referencePages = [],
    ): string;

    /**
     * The content of the reference pages alone, for a scope that reads no
     * record; empty when none of the pages has content the user may read.
     *
     * @param list<array{pid: int, relation: string}> $referencePages
     */
    public function assembleReferencePages(array $referencePages): string;
}
