.. SPDX-License-Identifier: GPL-3.0-or-later
.. SPDX-FileCopyrightText: Lufox Digital GmbH

..  include:: /Includes.rst.txt

..  _usage:

=====
Usage
=====

AI Cowriter works at three places of the TYPO3 backend. Which functions you see
depends on the setup of your site: the table in :ref:`introduction-functions`
shows what is on after the installation and what an administrator switches on.

Rich text editor
    Buttons in the toolbar, for text you write or edit:
    :ref:`writing dialog <usage-dialog>`,
    :ref:`alternative texts <usage-vision>`,
    :ref:`translation <usage-translation>`,
    :ref:`tasks menu <usage-tasks-menu>`,
    :ref:`image generation <usage-image-generation>` and
    :ref:`suggestions while you type <usage-inline-suggestions>`. The same buttons
    appear in the Visual Editor, see :ref:`configuration-visual-editor`.

Record form
    Buttons outside the rich text editor:
    :ref:`suggestions for one field <usage-field-suggestions>`,
    :ref:`suggestions for all fields <usage-field-overview>`,
    :ref:`images for file fields <usage-image-generation-file-fields>`,
    :ref:`tabs or accordion <usage-alternative-presentation>` and
    :ref:`audience variants <usage-audience-variant>`.

Module :guilabel:`AI` > :guilabel:`Cowriter`
    Shows which functions can run for you and how much you used them, see
    :ref:`usage-overview`.

..  figure:: /Images/Usage/Toolbar.png
    :alt: Toolbar of the rich text editor in two rows. The six Cowriter buttons
          are the last group: typewriter, image, translate with a menu,
          document with a menu, image with a sparkle, lines with a sparkle
    :class: with-border with-shadow
    :zoom: lightbox

    The Cowriter buttons are the last group of the toolbar, from left to right:
    writing dialog, alternative text, translation, tasks menu, image generation
    and the switch for inline suggestions. The last two appear only when an
    administrator switched them on.

Four rules hold for every function:

*   **You decide what is saved.** Most functions change only the form. Save the
    record to keep the result. A new element that tabs or accordion or an
    audience variant creates stays hidden until you show it. A generated image
    is stored in your upload folder at once.
*   **Your permissions apply.** The writing dialog reads saved content only from
    pages you may see. Field suggestions, tabs or accordion and audience variants
    work only in a record you may edit.
*   **Requests cost money.** Each request to a language model counts against your
    AI budget when an administrator set one. You can send 20 requests per
    minute; inline suggestions have a limit of their own.
*   **You mark generated content yourself.** AI Cowriter sets no mark on a text or
    an image it made. Where your site marks such content, switch on
    :guilabel:`Written by AI` on the :guilabel:`Access` tab of the page or the
    content element. The field comes from nr-llm. Other records, for example news,
    do not have it. What visitors see is up to the template of the site, see
    :ref:`nrllm:administration-ai-written-records`.

..  toctree::
    :titlesonly:

    Dialog
    Translation
    AltText
    Images
    InlineSuggestions
    FieldSuggestions
    TabsAccordion
    AudienceVariant
    AboutSuggestion
    Overview
