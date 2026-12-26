.. SPDX-License-Identifier: GPL-3.0-or-later
.. SPDX-FileCopyrightText: Lufox Digital GmbH

..  include:: /Includes.rst.txt

..  _configuration-translation:

===========
Translation
===========

The :ref:`translation <usage-translation>` needs the
:ref:`RTE preset <configuration-rte>` and a default LLM configuration or DeepL in
nr-llm.

..  _configuration-translation-languages:

Translation languages and formality
===================================

The menu :guilabel:`Cowriter - Translate` offers the languages of the site the edited
record belongs to: every language of the site configuration, labelled with
its title. Languages hidden from the frontend (``enabled: false``) are
included, so editors can translate into a language before it goes live.
When the record belongs to no
site (a record on the root page, pid 0, or in a folder outside every site),
the dropdown keeps its fixed list: German, English, French, Spanish,
Italian, Dutch, Portuguese, Polish, Japanese and Chinese. The same list
appears when none of the site's languages has a target code (for example a
site whose only language is ``fil_PH``, see below).

The target language is taken from the language's ``locale``:

*   The two-letter language code is used, the region is dropped:
    ``de_DE.UTF-8`` and ``de_CH.UTF-8`` both translate into ``de``.
*   English and Portuguese keep the region, because DeepL translates into
    their regional variants: ``en_GB`` gives ``en-GB``, ``en_US`` gives
    ``en-US``, ``pt_BR`` gives ``pt-BR``, ``pt_PT`` gives ``pt-PT``. Other
    regions of these languages (``en_AU``) give ``en`` or ``pt``.
*   Chinese gives ``zh``. DeepL translates ``zh`` into Simplified Chinese;
    the language model receives only "Chinese" and chooses the script
    itself. The regions that write Traditional Chinese keep their
    region: ``zh_TW`` gives ``zh-TW``, ``zh_HK`` gives ``zh-HK``, ``zh_MO``
    gives ``zh-MO``; a locale with the script ``Hant`` and no region gives
    ``zh-TW``, one with the script ``Hans`` gives ``zh``. DeepL has no target
    for these codes, so nr-llm translates them with the language model.
*   A language without a two-letter code (``fil_PH``) is not offered, nor
    is the ``C`` or ``POSIX`` locale.

Formality
---------

Each site language can set the formality of translations into it with the
key ``cowriterFormality``:

``default``
    No preference (the default when the key is missing).

``formal``
    Formal address, for German the "Sie" form.

``informal``
    Informal address, for German the "du" form.

Any other value counts as ``default``. DeepL applies the formality for the
languages it supports it for (with nr-llm 0.41: German, French, Italian,
Spanish, Dutch, Polish, Portuguese, Russian, Japanese) and ignores it for
the others; with
a language model as translator it becomes an instruction to keep that tone.

Set the key in the site module, in the field
:guilabel:`Cowriter: formality of translations` of the language, or directly in the
site configuration. The module is :guilabel:`Sites` > :guilabel:`Setup` in TYPO3 14
and :guilabel:`Site Management` > :guilabel:`Sites` in TYPO3 13.

..  code-block:: yaml
    :caption: config/sites/<identifier>/config.yaml

    languages:
      - languageId: 0
        title: English
        locale: en_US.UTF-8
        base: /
      - languageId: 1
        title: Deutsch
        locale: de_DE.UTF-8
        base: /de/
        cowriterFormality: formal

With this configuration the dropdown offers "English" (``en-US``) and
"Deutsch" (``de``), and German translations use the formal address.

..  note::

    Saving a site in the Sites module keeps only the language keys that
    have a field in the module. The extension adds a field for
    ``cowriterFormality``, so the setting survives an edit there.

..  _configuration-translation-polish:

Revising DeepL translations
---------------------------

A translation without a pinned LLM configuration goes to a specialized
translator such as DeepL when nr-llm has one for the language pair. A
language model can then revise that translation for fluency, terminology and
tone (nr-llm's "polish"). Both settings are in the
:ref:`extension configuration <configuration-extension-settings>`.

..  confval:: translation.polish
    :name: t3-cowriter-translation-polish
    :type: boolean
    :default: ``0``

    Switches the revision on. It applies only when the specialized
    translator translated the text. A translation that a language model
    writes anyway (no specialized translator for the pair, or a pinned
    configuration) is not revised a second time.

..  confval:: translation.polishInstruction
    :name: t3-cowriter-translation-polishInstruction
    :type: string
    :default: empty

    An additional instruction for the revising model, for example
    ``Address the reader directly.``. It is added to nr-llm's built-in
    revision instruction, which keeps meaning, formality, markup,
    placeholders and glossary terms. An empty value uses the built-in
    instruction alone.

Costs and fallback:

*   A revised translation uses two requests, the translator's and the
    language model's. Both count against the editor's
    :ref:`nr-llm budget <nrllm:administration-user-budgets>`.
*   The Cowriter does not use nr-llm's translation cache. Every translation
    with the revision sends both requests, also when the same text was
    translated before.
*   A failed revision does not stop the translation. When the language model fails,
    the budget refuses the second request, or the answer changes markup,
    placeholders or glossary terms, the editor gets the translator's text
    unchanged. One exception: when a term list or another guardrail stops the
    revision, the translation fails and the editor sees the reason.

The response of the translate route carries ``polished`` (``true`` or
``false``) when the setting is on and the specialized translator
translated, and ``polishReason`` with nr-llm's reason when the revision was
not applied (for example ``budget_refused`` or ``markup_changed``). Without
the setting the response is unchanged.
