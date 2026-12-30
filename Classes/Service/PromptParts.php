<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace Netresearch\T3Cowriter\Service;

/**
 * Builds the marked parts of a task prompt: the editor's text and the content
 * given for reference, each between its own pair of tags.
 *
 * The content can hold the same tags, for example in the text of a page. The
 * opening bracket of such a tag becomes an entity, so that the content cannot
 * end its part early. Ordinary HTML stays as it is, because the model returns
 * the editor's text with its markup.
 */
final class PromptParts
{
    private const EDITOR_CONTENT = 'editor_content';

    private const REFERENCE_CONTEXT = 'reference_context';

    /**
     * The opening bracket of one of the tags, open or closing, any case, any
     * spacing. The quantifiers are possessive, so a long run of white space is
     * read once.
     */
    private const TAG_START = '/<(?=\s*+\/?\s*+(?:' . self::EDITOR_CONTENT . '|' . self::REFERENCE_CONTEXT . ')\b)/iu';

    public function editorContent(string $content): string
    {
        return $this->mark(self::EDITOR_CONTENT, '', $content);
    }

    /**
     * @param string $introduction what the model shall do with the content
     */
    public function referenceContext(string $introduction, string $content): string
    {
        return $this->mark(self::REFERENCE_CONTEXT, $introduction . "\n", $content);
    }

    private function mark(string $tag, string $introduction, string $content): string
    {
        return '<' . $tag . ">\n" . $introduction . $this->neutralize($content) . "\n</" . $tag . '>';
    }

    private function neutralize(string $content): string
    {
        return preg_replace(self::TAG_START, '&lt;', $content)
            ?? '(the content could not be made safe to show and was withheld)';
    }
}
