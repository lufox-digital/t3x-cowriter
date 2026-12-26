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
:Needs: A model that can read images, and images of CKEditor's own image plugin
:Setup: :ref:`Configuration of the alternative texts <configuration-alt-text>`

..  warning::

    The button does not work with images that
    `rte_ckeditor_image <https://extensions.typo3.org/extension/rte_ckeditor_image>`__
    inserted. It answers "No image selected"
    (`issue 333 <https://github.com/lufox-digital/t3x-cowriter/issues/333>`__).
    The RTE presets of TYPO3 load no image plugin, so in most installations the
    button has no image it can describe.

1.  Click an image in the editor to select it
2.  Click the button; a notification says that the image is being analyzed
3.  The alternative text is set on the image
4.  Check the text: a model can describe an image wrongly

The text is written in the language of the record you edit: a content element in
the German language of the site gets a German alternative text. A new record
that has not been saved yet has no known language, and the model chooses one.
An administrator sets what the text should contain
(:ref:`configuration <configuration-alt-text>`).

The address of the image goes to the model, so the image needs an absolute
address that the provider can reach.
