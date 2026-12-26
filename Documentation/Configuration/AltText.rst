.. SPDX-License-Identifier: GPL-3.0-or-later
.. SPDX-FileCopyrightText: Lufox Digital GmbH

..  include:: /Includes.rst.txt

..  _configuration-alt-text:

=================
Alternative texts
=================

The button :ref:`Cowriter - Generate alt text <usage-vision>` needs the
:ref:`RTE preset <configuration-rte>` with the image plugin of
``rte_ckeditor_image`` (:ref:`example <configuration-image-generation>`) and a
default LLM configuration whose model can read images.

The server reads the image file with the editor's file permissions and sends a
copy of it to the provider, with at most 1024 pixels on the longer side. For a
larger image, a GIF, or a PNG or WebP file of more than 512 KB, the image
processing of TYPO3 (GraphicsMagick or ImageMagick) creates the copy. For an
image of CKEditor's own image plugin, only the address goes to the provider, so
it must be an absolute address that the provider can reach.

The button :guilabel:`Cowriter - Generate alt text` sends the selected image with an
instruction to the vision model. The instruction is set in the extension
configuration:

..  confval:: altText.prompt
    :name: t3-cowriter-altText-prompt
    :type: string
    :default: empty (``Generate a concise, descriptive alt text for this image.``)

    The instruction for alt texts. An empty value uses the built-in
    instruction shown as the default.

    Example: ``Write an alt text of at most 120 characters for a screen
    reader. Describe what the image shows, not how it looks. Do not start
    with "Image of".``

The Cowriter adds the language of the edited record to the instruction, for
example ``Answer in German (Germany).``. The language comes from the
record's language field and the locale of that language in the site
configuration, and is resolved on the server. There is no language hint
when the record has not been saved yet, has no language field, belongs to
no site, is set to "all languages", or when the editor may not read the
record, its page or its language.

A request to the AJAX route may still send its own instruction in the
``prompt`` field; it replaces the configured one, as it did before the
setting existed. The button in the editor sends none. The language hint is
added in both cases.
