.. SPDX-License-Identifier: GPL-3.0-or-later
.. SPDX-FileCopyrightText: Lufox Digital GmbH

..  include:: /Includes.rst.txt

..  _configuration-image-generation:

================
Image generation
================

With :guilabel:`Cowriter - Generate image` an editor describes an image,
nr-llm's OpenAI image service generates it, and the Cowriter stores it as a
file and inserts it into the text. File fields such as the images of a
content element get a :guilabel:`Generate image` button as well
(:ref:`configuration-image-generation-file-fields`). The feature is off until
an administrator switches it on in the
:ref:`extension configuration <configuration-extension-settings>`.

..  confval:: image.enable
    :name: t3-cowriter-image-enable
    :type: boolean
    :default: ``0``

    Shows the toolbar button and the button in file fields, and opens the
    route. While it is off, the button is removed from every CKEditor
    toolbar, file fields do not get it, and the route answers with HTTP 403.

..  confval:: image.model
    :name: t3-cowriter-image-model
    :type: string
    :default: empty

    The OpenAI image model, for example ``gpt-image-2`` or
    ``gpt-image-2.5-flare``. Empty uses an active OpenAI image model from the model
    list of nr-llm (:guilabel:`AI` > :guilabel:`Setup` > :guilabel:`Models`): the one
    marked as default, otherwise the first in the list. ``gpt-image-2`` runs when
    the list holds none. The Cowriter does not read nr-llm's setting
    ``image.dalle.defaultModel``.

Requirements and behaviour:

*   The image plugin of ``netresearch/rte-ckeditor-image`` (extension key
    ``rte_ckeditor_image``) must be loaded in the editor configuration. The
    shipped preset ``cowriter`` does not load it. Create a preset of your own that
    imports both:

    ..  code-block:: yaml
        :caption: EXT:your_ext/Configuration/RTE/YourConfig.yaml

        imports:
          - { resource: 'EXT:t3_cowriter/Configuration/RTE/Cowriter.yaml' }
          - { resource: 'EXT:rte_ckeditor_image/Configuration/RTE/Plugin.yaml' }

    Register the preset, then select it in the Page TSconfig with
    ``RTE.default.preset = your_preset``:

    ..  code-block:: php
        :caption: EXT:your_ext/ext_localconf.php

        $GLOBALS['TYPO3_CONF_VARS']['RTE']['Presets']['your_preset']
            = 'EXT:your_ext/Configuration/RTE/YourConfig.yaml';

    The image is inserted as that plugin's image with its file reference
    (``data-htmlarea-file-uid``), like an image chosen in the file browser.
    The RTE presets of TYPO3 load no image plugin, and the core RTE
    processing removes a plain ``<img>`` on save (``denyTags: img`` in
    :file:`EXT:rte_ckeditor/Configuration/RTE/Processing.yaml`). Without
    the plugin the button is shown disabled, says why, and requests
    nothing.
*   An OpenAI API key in the nr-llm extension configuration
    (``providers.openai.apiKeyIdentifier``).
*   The editor needs a folder to store the image in: the folder TYPO3 uses
    for the editor's uploads (user TSconfig ``options.defaultUploadFolder``,
    otherwise the first default folder of a storage the editor may write
    to). The storage must be public. Without such a folder the request is
    refused before the image is generated, so nothing is paid for.
*   The file is added with the editor's own file permissions and file
    mounts. Its name is made from the first words of the description and a
    random suffix, for example :file:`a-lighthouse-at-dusk-3f9c2a1b.png`.
*   Only the image data the model returns is stored, never a URL. It must be
    a PNG, JPEG or WebP image of at most 10 MB; anything else is refused.
*   Each image counts against the editor's
    :ref:`nr-llm budget <nrllm:administration-user-budgets>`. nr-llm 0.41
    has prices for ``gpt-image-2``, ``gpt-image-1.5``, ``gpt-image-1-mini``,
    ``gpt-image-1`` and the DALL·E models, but none for the
    ``gpt-image-2.5`` models. Unless their record in nr-llm's model list
    carries a price, their images count with cost 0 against a cost limit;
    request limits apply in every case.
*   A generation can take one to two minutes; nr-llm waits up to 300
    seconds for OpenAI. What cuts such a request off is PHP-FPM's
    `request_terminate_timeout
    <https://www.php.net/manual/en/install.fpm.configuration.php>`__ and the
    read timeouts of the web server and of proxies in front of TYPO3; allow
    them more than that. PHP's ``max_execution_time`` does not count the
    wait on Linux, because it measures only the script's own execution and
    not stream operations such as the request to OpenAI (`PHP manual,
    set_time_limit() <https://www.php.net/manual/en/function.set-time-limit.php>`__;
    on Windows the real time counts). A request that is cut off inserts
    nothing. Whether the image was stored depends on when it was cut off:
    after the image was generated and stored, the file is in the upload
    folder; before that, there is none. The editor's message says that the
    image may already be in the upload folder.
*   The editor may close the dialog while the image is generated. The
    request goes on, and the image is inserted where the cursor was when
    the editor clicked the button, also when the text was edited in the
    meantime. This holds as long as the record stays open: saving or closing
    the record, or leaving the page, ends the wait for the answer. The image is then stored in the upload
    folder but not inserted; the file field control behaves the same.
*   The description becomes the image's alternative text and the editor is
    told to check it. Extensions that react to new files, such as one that
    writes alternative texts on upload, also run for a generated image.

..  _configuration-image-generation-file-fields:

In file fields
==============

File fields in the record editor (TCA ``type`` ``file``, for example the
images and media of a content element or the media of a page) get a
:guilabel:`Generate image` button below their file list. It uses the same
route, setting, folder and checks as the rich text editor. The stored file
is added to the field as a new file reference, exactly as if the editor had
selected it in the file browser; it is kept when the record is saved. The rich text editor's image plugin is not needed for this.

The button is shown only when all of these hold:

*   ``image.enable`` is on.
*   The editor has a folder to store the image in (see above). TYPO3's own
    upload button may use a different folder for a field, set with user
    TSconfig ``options.defaultUploadFolder`` per table and field; the
    generated image always goes to the editor's general upload folder.
*   The field accepts PNG files by its ``allowed`` and ``disallowed``
    lists. The route cannot ask the model for another format (nr-llm 0.41
    has no option for it), and OpenAI's image models return PNG, so a field
    that takes only JPEG or WebP gets no button. Should a model still return
    another format the field does not accept, the image is stored but not
    added, and the editor is told so.
*   The field is not read-only, and its appearance does not switch off the
    add controls (``showFileSelectors: false``) or uploads
    (``fileUploadAllowed`` set to a false value such as ``0``, also from
    TSconfig).

When the field holds ``maxitems`` files, the button is hidden, like
TYPO3's own add buttons, and it comes back when a file reference is
removed. It is built on the PSR-14 event
:php:`TYPO3\CMS\Backend\Form\Event\CustomFileControlsEvent`, which
TYPO3 13.4 and 14.3 both dispatch.

The new file reference gets no alternative text of its own. Like a file
selected from the file list, it shows the alternative text of the file's
metadata, which the Cowriter does not write; an extension that fills it for
new files fills it for a generated image as well.
