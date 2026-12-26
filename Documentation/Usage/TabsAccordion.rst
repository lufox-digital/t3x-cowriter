.. SPDX-License-Identifier: GPL-3.0-or-later
.. SPDX-FileCopyrightText: Lufox Digital GmbH

..  include:: /Includes.rst.txt

..  _usage-alternative-presentation:

=================
Tabs or accordion
=================

Turns a long text into a new :guilabel:`Tabs` or :guilabel:`Accordion` element with
one tab or panel per section. The original element stays.

:Place: Content elements :guilabel:`Regular Text Element`,
    :guilabel:`Text & Images` and :guilabel:`Text & Media`, button
    :guilabel:`Present as tabs or accordion` next to the rich text field
:After the installation: Off; an administrator switches it on with
    ``presentation.enable``
:Needs: The extension ``bootstrap_package``; a text model only when the headings do
    not give 2 to 12 sections
:Setup: :ref:`Configuration of tabs or accordion <configuration-alternative-presentation>`

1.  Save the element: the button works with the saved text. In a workspace, an
    element that already has a changed version there has no button
2.  Click :guilabel:`Present as tabs or accordion` (or focus it and press
    :kbd:`Enter` or :kbd:`Space`)
3.  Below the field you see the proposed sections: a title you can change
    and the beginning of the section's text
4.  Choose :guilabel:`Tabs` or :guilabel:`Accordion`
5.  Click :guilabel:`Create element`

..  figure:: /Images/Usage/TabsOrAccordion.png
    :alt: Panel "Present as tabs or accordion" below the rich text field: the
          choice between Tabs and Accordion, three section titles in text
          fields with the beginning of each section, a note about the new
          element, and the buttons Create element and Cancel
    :class: with-border with-shadow
    :zoom: lightbox

    The proposal for a text with three headings.

The new element appears directly after this one, on the same page and in
the same column. **It is hidden** until you switch: this element stays
visible and is not changed, so visitors see no difference yet. Below the
proposal you then have three buttons:

*   :guilabel:`Show the new element and hide the original` makes the new
    element visible and hides this one, in one step. In a workspace both
    changes are part of your workspace: publish the two elements together,
    so the live page never shows both or neither. The button is not
    offered for an element with translations or for a connected
    translation (see below).
*   :guilabel:`Open the page in the Layout module` shows the page with the
    new element, so you can check it first.
*   :guilabel:`Open the new element` opens it for editing.

If the form has unsaved changes, the last two buttons ask first, as every
link out of the form does. :kbd:`Escape` or :guilabel:`Cancel` closes the
proposal without creating anything; while the element is being created,
the proposal stays open until the result is there.

An element with translations is not switched. Translated pages show a
translation only while the element in the default language is visible:
hiding this element would hide its translations too. To replace it:

1.  In the :guilabel:`Layout` module, translate the new element into each
    language (:guilabel:`Translate`)
2.  Make the new element and its translations visible
3.  Hide this element

Do not delete it: deleting an element in the default language also deletes
its translations. The proposal and the result say so.

What the new element takes over from the original: the header, the
column, the language, its access restrictions (user groups, publish date and
expiration date) and,
where you may edit them, the header layout, frame and spacing. The images
of a :guilabel:`Text & Images` or :guilabel:`Text & Media` element go
into the first tab or panel; the proposal says when you may not add
images there, and then they are not taken over. Anything else (for
example a link on the header, the subheader, the image position or
categories) is not taken over.

A translation that is connected to its default-language element becomes a
new element of its own in that language, not connected to the default
language (the proposal says so). On a page in connected translation mode
the page module then reports the page as mixed. Such a translation is not
switched either. On a site that falls back to the default language the new
element may not appear as expected: on TYPO3 13.4 not at all, on 14.3 next
to the default-language content. To replace such a translation, create the
new element from the default-language element instead and translate it.

A text is divided at its headings of level 2, or of level 3 when it has none of
level 2; the heading becomes the title of its tab and text before the first
heading becomes an "Introduction". When the headings do not give 2 to 12
sections, the AI divides the text. It only chooses where sections start and
suggests their titles; your text is not rewritten. Only this second case counts
against your AI budget. The
introduction is named in the language of the element ("Einleitung" for a
German element). In a workspace the new element is created in your
workspace.

The button only appears when you may create such an element on the page.
Below the proposal, :ref:`usage-about` says whether the AI was asked: for a
text divided at its headings it says that no language model was used.
