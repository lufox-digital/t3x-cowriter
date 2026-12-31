.. SPDX-License-Identifier: GPL-3.0-or-later
.. SPDX-FileCopyrightText: Lufox Digital GmbH

..  include:: /Includes.rst.txt

..  _usage-vision:

=================
Alternative texts
=================

Describes the selected image with a vision model and sets the answer as the
image's alternative text.

:Place: Toolbar of the rich text editor, button
    :guilabel:`Cowriter - Generate alt text`
:After the installation: Appears when the :ref:`RTE preset <configuration-rte>` is
    set
:Needs: A model that can read images, and an RTE preset with the image plugin of
    `rte_ckeditor_image <https://extensions.typo3.org/extension/rte_ckeditor_image>`__
:Setup: :ref:`Configuration of the alternative texts <configuration-alt-text>`

1.  Click an image in the editor to select it
2.  Click the button; a notification says that the image is being analyzed
3.  The alternative text is set on the image, in place of the text in the file's
    metadata; the metadata does not change
4.  Check the text in the image dialog: a model can describe an image wrongly

The button works only with images inserted with the image plugin. For any other
image, for example one with an external address that was typed into the source
code, a notice says that no text was set. No request goes to a model, and the
content stays unchanged.

The text is written in the language of the record you edit: a content element in
the German language of the site gets a German alternative text. A new record
that has not been saved yet has no known language, and the model chooses one.
An administrator sets what the text should contain
(:ref:`configuration <configuration-alt-text>`).

The model gets a copy of the image with at most 1024 pixels on the longer side.
The copy has no metadata, for example the place where a photo was taken. It is
sent only when you may read the file. The button also works on a website that the
provider cannot reach. PNG, JPEG, WebP and GIF files work, and AVIF files when the
server can convert them. SVG files do not work.
