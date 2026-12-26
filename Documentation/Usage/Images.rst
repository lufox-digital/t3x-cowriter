.. SPDX-License-Identifier: GPL-3.0-or-later
.. SPDX-FileCopyrightText: Lufox Digital GmbH

..  include:: /Includes.rst.txt

..  _usage-image-generation:

================
Image generation
================

Creates an image from your description, stores it as a file in your upload folder
and inserts it into the text or adds it to a file field.

:Place: Toolbar of the rich text editor, button
    :guilabel:`Cowriter - Generate image`; file fields, button
    :guilabel:`Generate image`
:After the installation: Off; an administrator switches it on with
    ``image.enable``
:Needs: An OpenAI API key in nr-llm and an upload folder you may write to; in the
    rich text editor also the extension ``rte_ckeditor_image`` and an RTE preset
    that loads its image plugin
:Setup: :ref:`Configuration of the image generation <configuration-image-generation>`

In the rich text editor
=======================

1.  Place the cursor where the image should go
2.  Click the Generate image button
3.  Check the proposed description, change it, or write your own (up to
    1000 characters), and click :guilabel:`Generate`
4.  Wait while the image is generated; this can take one or two minutes
5.  The image is stored in your upload folder and inserted at the cursor

..  figure:: /Images/Usage/GenerateImage.png
    :alt: Dialog "Cowriter - Generate image": the purpose of the image, a
          text field with a proposed description, a note that the proposal
          comes from the page data, and the buttons Cancel and Generate
    :class: with-border with-shadow
    :zoom: lightbox

    The dialog proposes a description from the saved record. No request goes to a
    model before you click :guilabel:`Generate`.

The dialog :guilabel:`Cowriter - Generate image` says what the image is
for, for example *for element "Lighthouse day trip" on page "Lighthouse day
trip"*, and
proposes a description built from the element's header, the page title
and the beginning of the element's text. The proposal is marked as such:
it is put together from the saved record, not written by the AI, and no
request goes to the AI until you click :guilabel:`Generate`. It goes into
the description field only while the field is empty, so text you started
to type is never replaced. A new element that has not been saved yet gets
no proposal. Below, :ref:`usage-about` names the image model and says that
only your description is sent.

The description, shortened to 250 characters, becomes the image's alternative
text. It says what you
asked for, not what the model drew: check it and correct it where needed.
You can close the dialog while the image is generated and go on editing:
the image is still inserted when it is ready, where the cursor was when you
clicked the button, as long as the record stays open. If you save or close
the record or leave the page in the meantime, nothing is inserted;
the image is then in your upload folder. If the request is cut off, for example by a
timeout, a message says so; the image may then already be in your upload
folder.

..  _usage-image-generation-file-fields:

For a file field
================

File fields, such as :guilabel:`Images` or :guilabel:`Media elements` of a content
element, have a :guilabel:`Generate image` button below the list of files.
This button needs no image plugin.

1.  Click :guilabel:`Generate image` below the field
2.  Check the proposed description or write your own (up to 1000
    characters) and click :guilabel:`Generate`
3.  Wait while the image is generated; this can take one or two minutes
4.  The image is stored in your upload folder and added to the field as a
    new file
5.  Save the record to keep it

You can close the dialog while the image is generated: the image is still
added to the field when it is ready, as long as the record stays open. If
you save or close the record or leave the page in the meantime, it is not
added; it is then in your upload folder. The dialog names the field and the
record the image is for and proposes a description from the record, as in
the rich text editor. When the field is full, the button is
hidden until you remove a file. Fields that do not accept PNG files have
no button. The new file has no alternative text of its own: enter one
in the file's field :guilabel:`Alternative Text` where needed.
