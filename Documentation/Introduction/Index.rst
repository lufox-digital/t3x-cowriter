.. SPDX-License-Identifier: GPL-3.0-or-later
.. SPDX-FileCopyrightText: Lufox Digital GmbH

..  include:: /Includes.rst.txt

..  _introduction:

============
Introduction
============

What does it do?
================

AI Cowriter adds AI functions to the places where editors work in the TYPO3
backend: the rich text editor, the form fields of pages and content elements, and
file fields. It proposes; the editor checks the proposal, changes it and decides
what is saved.

It is made for

*   **editors**, who write and maintain pages and want help with texts, titles,
    descriptions and translations without leaving the record,
*   **administrators and integrators**, who decide which functions are on, which AI
    provider and model answer, and how much each person may use.

The extension does not talk to an AI provider itself. All requests go through the
extension ``nr_llm`` (:ref:`LLM Foundation <nrllm:start>`), which holds the providers,
API keys, models and budgets. You can use OpenAI, Anthropic, Google Gemini,
Mistral, a local model with Ollama and others, see
:ref:`configuration-provider`.

..  figure:: /Images/Usage/FieldOverviewDialog.png
    :alt: Dialog "AI suggestions for all fields" over the properties of a page: a
          table with a checkbox, the field, its current value, an editable
          suggestion and the reason for it
    :class: with-border with-shadow
    :zoom: lightbox

    One request reviews all text fields of a page. The editor checks the values to
    apply and saves the record.

..  _introduction-functions:

Functions
=========

Every function needs ``nr_llm``, and most need a default LLM configuration there.
Image generation, tabs made from headings, translation by DeepL, and tasks or inline
suggestions with a configuration of their own work without it. The column *After the installation* says what an editor sees before
an administrator changes a setting:

*   **On**: visible at once.
*   **With the RTE preset**: visible when the
    :ref:`RTE preset <configuration-rte>` is set. The extension does not set it.
*   **Off**: an administrator switches it on in the
    :ref:`extension configuration <configuration-extension-settings>`.

..  list-table::
    :header-rows: 1
    :widths: 26 24 22 28

    *   -   Function
        -   Place
        -   After the installation
        -   Also needs
    *   -   :ref:`Suggestions for one field <usage-field-suggestions>`: titles, URL
            segment, SEO and social media texts, headers
        -   Next to the field
        -   On
        -   ``seo`` for the SEO and social media fields
    *   -   :ref:`Suggestions for all fields <usage-field-overview>` of a record in
            one table, each with a reason
        -   Document header of the record form
        -   On
        -   ``seo`` for the SEO and social media fields
    *   -   :ref:`Writing dialog <usage-dialog>`: write, revise, shorten, extend;
            tasks, saved prompts, own instructions
        -   Rich text editor
        -   With the RTE preset
        -   Nothing; :ref:`content tasks <configuration-tasks>` are optional
    *   -   :ref:`Translation <usage-translation>` of the selected text
        -   Rich text editor
        -   With the RTE preset
        -   Nothing; DeepL is optional
    *   -   :ref:`Alternative texts <usage-vision>` for images in the text
        -   Rich text editor
        -   With the RTE preset
        -   A model that reads images; does not work with images of
            ``rte_ckeditor_image`` (`issue 333 <https://github.com/lufox-digital/t3x-cowriter/issues/333>`__)
    *   -   :ref:`Image generation <usage-image-generation>`
        -   Rich text editor, file fields
        -   Off (``image.enable``)
        -   An OpenAI API key; in the rich text editor also an RTE preset with
            the plugin of ``rte_ckeditor_image``
    *   -   :ref:`Inline suggestions <usage-inline-suggestions>` while you type
        -   Rich text editor
        -   Off (``inlineSuggestions.enable``)
        -   The RTE preset; best a fast model
    *   -   :ref:`Tabs or accordion <usage-alternative-presentation>` from a long text
        -   Content elements with text
        -   Off (``presentation.enable``)
        -   ``bootstrap_package``
    *   -   :ref:`Audience variant <usage-audience-variant>` of a content element
        -   Content elements with text
        -   Off (``variant.enable``)
        -   An audience in nr-llm; ``contexts`` to show the variant only to its
            audience
    *   -   :ref:`Overview module <usage-overview>`: readiness, usage, budget
        -   Module :guilabel:`AI` > :guilabel:`Cowriter`
        -   On for administrators; editors need the module in their group
        -   Nothing

The buttons of the rich text editor also appear in the frontend preview of the
`Visual Editor <https://extensions.typo3.org/extension/visual_editor>`__, see
:ref:`configuration-visual-editor`. The backend labels are available in English and
German.

Costs and control
=================

*   Each request to a language model counts against the
    :ref:`budget <nrllm:administration-user-budgets>` of the backend user when an
    administrator set one in nr-llm. The writing dialog shows each person their
    own usage.
*   A backend user can send 20 requests per minute, and 12 inline suggestions per
    minute.
*   API keys never reach the browser. The server sends and changes the content
    of records only with the permissions of the backend user.
*   :ref:`About this suggestion <usage-about>` shows which model answered and which
    data it received.

Requirements
============

*   TYPO3 13.4 LTS or 14.3 LTS
*   PHP 8.2 to 8.6
*   The system extension ``rte_ckeditor``
*   ``nr_llm`` 0.43.9 to 0.55
