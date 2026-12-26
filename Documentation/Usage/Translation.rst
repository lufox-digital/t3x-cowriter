.. SPDX-License-Identifier: GPL-3.0-or-later
.. SPDX-FileCopyrightText: Lufox Digital GmbH

..  include:: /Includes.rst.txt

..  _usage-translation:

===========
Translation
===========

Translates the text you selected into one of the languages of your site and
keeps the formatting.

:Place: Toolbar of the rich text editor, button :guilabel:`Cowriter - Translate`
:After the installation: Appears when the :ref:`RTE preset <configuration-rte>` is
    set
:Needs: A text model, or DeepL set up in nr-llm
:Setup: :ref:`Configuration of the translation <configuration-translation-languages>`

1.  Select the text you want to translate
2.  Click :guilabel:`Cowriter - Translate` in the toolbar
3.  Choose the target language from the dropdown
4.  A notification confirms the translation is in progress
5.  The selected text is replaced with the translation

..  figure:: /Images/Usage/TranslateMenu.png
    :alt: Rich text field with selected text and the open menu of the
          translate button: English, German, French
    :class: with-border with-shadow
    :zoom: lightbox

    The menu lists the languages of the site.

The dropdown lists the languages of the site the record belongs to, with
the titles of the site configuration. Translations into a language use the
formality configured for it, for example the formal address for German.
Records outside every site get a fixed list: German, English, French,
Spanish, Italian, Dutch, Portuguese, Polish, Japanese and Chinese. See
:ref:`configuration-translation-languages`.

DeepL translates when it is set up in nr-llm (an API key is configured
and stored) and supports the target language. Otherwise the language
model of the default
:ref:`LLM configuration <nrllm:configuration-llm>` from the nr-llm
extension translates.

When the administrator switched on the revision of DeepL translations
(:ref:`configuration-translation-polish`), a language model revises the
translation before it replaces the selection. This takes a second request
and a little longer. The success notification then reads "Translated to
… and revised by AI". When the revision cannot be applied, the DeepL
translation is inserted as it came and the notification has no hint. When a term
list or another guardrail stops the revision, nothing is inserted and the message
names the reason.

..  note::

    Inline translation requires text to be selected. A warning
    notification appears if no text is selected. To translate the whole text
    of the field, select all of it first. A selection can have up to 32,768
    characters including its HTML. Translate a longer text in parts.

..  tip::

    Translation preserves HTML formatting. If you select bold or
    linked text, the formatting is maintained in the translated
    output.
