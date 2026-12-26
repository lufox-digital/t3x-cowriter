.. SPDX-License-Identifier: GPL-3.0-or-later
.. SPDX-FileCopyrightText: Lufox Digital GmbH

..  include:: /Includes.rst.txt

..  _configuration:

=============
Configuration
=============

This chapter is for administrators and integrators. Three steps make the
extension usable; the pages below the steps describe the settings of each
function.

1.  :ref:`Connect an AI provider <configuration-provider>`
2.  :ref:`Create the content tasks <configuration-tasks>`
3.  :ref:`Show the buttons in the rich text editor <configuration-rte>`

The field suggestions need only the first step.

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
    Troubleshooting

..  _configuration-provider:

Connect an AI provider
======================

The extension ``nr_llm`` (:ref:`manual <nrllm:start>`) holds the providers, the API
keys, the models and the budgets. AI Cowriter has no provider settings of its
own.

The setup wizard, the first entry in :guilabel:`AI` > :guilabel:`Setup`, creates a
provider, its models and a configuration in one pass. It does not mark the
configuration as default: do that under :guilabel:`AI` > :guilabel:`Setup` >
:guilabel:`Configurations`. By hand:

1.  Open :guilabel:`AI` > :guilabel:`Setup`
2.  Add a provider with its API key
3.  Add a model of this provider
4.  Create an LLM configuration with this model and set it as default

nr-llm has adapters for OpenAI, Azure OpenAI, Anthropic, Google Gemini,
OpenRouter, Mistral, Groq, Together AI, Fireworks AI, Perplexity, Ollama for
local models, and any service with an OpenAI-compatible interface. The fields are
described in the
:ref:`provider configuration <nrllm:configuration-provider>` of nr-llm.

Some functions need more than a text model:

*   Image generation uses only OpenAI and reads the API key from the extension
    configuration of nr-llm.
*   Alternative texts need a model that can read images.
*   Translation uses DeepL first when nr-llm has a DeepL API key.

..  _configuration-tasks:

Create the content tasks
========================

The writing dialog offers the active :ref:`tasks <nrllm:configuration-tasks>` of
nr-llm with the category ``content``. An installation contains no such task.
Without one the dialog offers only an own instruction and the saved prompts. The use-case
pack *Editorial Starter* of nr-llm creates ten of them, for example "Rewrite for
clarity", "Correct spelling and grammar" and "Summarise for a teaser", together
with one entry each for the audience and the tone of voice. It also creates the LLM
configuration *Editorial Starter*, and its tasks run with this configuration:

..  code-block:: bash
    :caption: Create the tasks of the pack "Editorial Starter"

    vendor/bin/typo3 nrllm:usecasepack:install editorial-starter

The same pack is in the backend under :guilabel:`AI` > :guilabel:`Setup` >
:guilabel:`Get Started`, see
:ref:`the manual of nr-llm <nrllm:administration-usecase-packs>`.

To write a task of your own:

1.  Open :guilabel:`AI` > :guilabel:`Authoring` > :guilabel:`Tasks`
2.  Create a task with the category ``content``
3.  Enter a name, a description and an identifier; the editor sees name and
    description
4.  Write the prompt. The dialog sends the text of the editor along with it. The
    placeholder ``{{input}}`` of nr-llm is not needed here: the dialog removes it

..  code-block:: text
    :caption: Example prompt

    Rewrite the following text for readers who do not know the topic. Keep all
    facts. Return only the rewritten text.

A task can name its own LLM configuration. Without one, the configuration that
the site of the record names runs, and otherwise the default configuration.

..  _configuration-rte:

Show the buttons in the rich text editor
========================================

The extension registers the RTE preset ``cowriter`` and does not activate it. Use
this preset, or add the buttons to a preset of your own.

Use the shipped preset
----------------------

1.  Open the page properties of your root page
2.  Go to the tab :guilabel:`Resources`, field :guilabel:`Page TSconfig`
3.  Add this line:

    ..  code-block:: typoscript

        RTE.default.preset = cowriter

All pages below inherit the preset. It contains all six Cowriter buttons.

..  figure:: /Images/pagetsconfig.png
    :alt: Properties of the root page, tab Resources: the field Page TSconfig
          with the line RTE.default.preset = cowriter
    :class: with-border with-shadow
    :zoom: lightbox

    The Page TSconfig field with ``RTE.default.preset = cowriter``.

Extend your own preset
----------------------

Add the module and the buttons to your RTE configuration, for example
:file:`your_ext/Configuration/RTE/YourConfig.yaml`:

..  code-block:: yaml

    editor:
      config:
        importModules:
          - { module: '@netresearch/t3_cowriter/cowriter', exports: ['Cowriter'] }
        toolbar:
          items:
            - cowriter
            - cowriterVision
            - cowriterTranslate
            - cowriterTemplates
            - cowriterImage
            - cowriterInlineSuggestions

The six toolbar items are:

``cowriter``
    :ref:`Writing dialog <usage-dialog>`

``cowriterVision``
    :ref:`Alternative texts <usage-vision>`

``cowriterTranslate``
    :ref:`Translation <usage-translation>` with a menu of the languages of the
    site, see :ref:`configuration-translation-languages`

``cowriterTemplates``
    :ref:`Tasks menu <usage-tasks-menu>`

``cowriterImage``
    Generate an image from a description and insert it, see
    :ref:`configuration-image-generation`. The button appears only while
    ``image.enable`` is on, and it works only together with the image
    plugin of ``netresearch/rte-ckeditor-image``.

``cowriterInlineSuggestions``
    Lets each editor switch inline suggestions off and on again, see
    :ref:`configuration-inline-suggestions`. The button appears only while
    ``inlineSuggestions.enable`` is on. The suggestions themselves do not
    need it: without the button in the toolbar they are on for every editor.

..  tip::

    You can include only the toolbar items you need. For example, if you
    only want the writing dialog and the translation, omit ``cowriterVision``
    and ``cowriterTemplates``.

..  warning::

    When your preset imports another preset, TYPO3 appends your ``toolbar.items`` to
    the imported list: list only the Cowriter items then, or every button appears
    twice. When it imports no preset with a toolbar, the toolbar holds only the
    items you list. If buttons are missing, check this list first.

..  _configuration-visual-editor:

Visual Editor
-------------

The Cowriter buttons also work in the
`Visual Editor <https://github.com/FriendsOfTYPO3/visual_editor>`__
(``friendsoftypo3/visual-editor``), which edits content in the frontend
preview of a page. The Visual Editor starts CKEditor 5 with the RTE preset of
the edited field, the same preset the backend form uses, so the configuration
above applies unchanged and the Cowriter needs no setting of its own.

What the site has to provide:

*   The template renders the field with ``f:render.text``, for example
    ``{record -> f:render.text(field: 'bodytext')}``. A field rendered with
    ``f:format.html`` is not editable in the Visual Editor. ``f:render.text``
    needs a record object; for content elements, add the
    ``record-transformation`` data processor. The Visual Editor's README
    describes both.
*   The preset lists the Cowriter module and toolbar items, see
    :ref:`configuration-rte`.

The buttons take the record from the element the Visual Editor puts around
each editable field (``<ve-editable-rich-text table uid field>``). With it,
the requests that name a record name the same one as in the backend form
(the translate request names none, in the form either): the LLM
configuration of the record's site, the content scopes of the dialog and the
translate menu's site languages behave as in the form, with the exceptions
listed below. Every request goes to
the same backend routes and is checked against the logged-in backend user's
permissions, as in the form.

The route URLs and labels the buttons need are added to a frontend page only
while a backend user edits it and the Visual Editor has loaded the Cowriter
module for an editable field. Pages seen by visitors do not contain them.
Pages that an earlier version of the Cowriter put in the page cache keep them
until the page cache is flushed; flush it after the upgrade.

Known limits:

*   Visual Editor 1.10.4 cannot render a field whose preset lists a module in
    ``importModules`` as a plain string instead of
    ``{ module: ..., exports: [...] }``; the field then shows an error in the
    preview. The preset of ``netresearch/rte-ckeditor-image`` uses the
    ``{ module, exports }`` form since version 13.10.5; with an older version,
    or another preset with a plain string, the Visual Editor needs a Composer
    patch to its ``TextViewHelper``.
*   For a rich-text field of a page record, the translate menu takes the
    languages of the parent page's site; on a site's root page it shows the
    fixed list.

..  _configuration-extension-settings:

Extension configuration
=======================

The switches of the functions are in the extension configuration of
``t3_cowriter``. Open it as a system maintainer: in TYPO3 14
:guilabel:`System` > :guilabel:`Settings` > :guilabel:`Extension Configuration`, in
TYPO3 13 :guilabel:`Admin Tools` > :guilabel:`Settings` >
:guilabel:`Extension Configuration`. A request from an editor cannot change these
settings.

..  list-table::
    :header-rows: 1
    :widths: 45 15 40

    *   -   Setting
        -   Default
        -   Function
    *   -   ``fieldSuggestions.fields``
        -   ``default``
        -   :ref:`Field suggestions <configuration-field-suggestions>`; empty
            switches them off
    *   -   ``fieldSuggestions.count``
        -   ``3``
        -   Suggestions per field
    *   -   ``prompts.sharedNeedApproval``
        -   ``1``
        -   :ref:`Saved prompts <configuration-saved-prompts>`
    *   -   ``altText.prompt``
        -   empty
        -   :ref:`Alternative texts <configuration-alt-text>`
    *   -   ``translation.polish``, ``translation.polishInstruction``
        -   ``0``, empty
        -   :ref:`Revision of DeepL translations <configuration-translation-polish>`
    *   -   ``image.enable``, ``image.model``
        -   ``0``, empty
        -   :ref:`Image generation <configuration-image-generation>`
    *   -   ``inlineSuggestions.enable``, ``.delay``, ``.minChars``,
            ``.configuration``
        -   ``0``, ``1200``, ``30``, empty
        -   :ref:`Inline suggestions <configuration-inline-suggestions>`
    *   -   ``presentation.enable``
        -   ``0``
        -   :ref:`Tabs or accordion <configuration-alternative-presentation>`
    *   -   ``variant.enable``
        -   ``0``
        -   :ref:`Audience variant <configuration-audience-variant>`

The module :guilabel:`AI` > :guilabel:`Cowriter` shows the current values and
whether each function can run, see :ref:`usage-overview`.

Rate limits
===========

A backend user can send 20 requests per minute. Inline suggestions have their own
limit of 12 requests per minute. Above a limit the server answers with HTTP 429
and a ``Retry-After`` header. The two values are parameters in
:file:`Configuration/Services.yaml` and have no setting in the backend.

Security
========

All requests go through the TYPO3 backend to nr-llm. API keys never reach the
browser, every request needs a backend session, and the server checks the
permissions of the backend user. What is sent to a provider and how an answer
enters the editor is described in the
`security assurance document
<https://github.com/lufox-digital/t3x-cowriter/blob/main/docs/SECURITY-ASSURANCE.md>`__.
