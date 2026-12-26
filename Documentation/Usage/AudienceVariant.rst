.. SPDX-License-Identifier: GPL-3.0-or-later
.. SPDX-FileCopyrightText: Lufox Digital GmbH

..  include:: /Includes.rst.txt

..  _usage-audience-variant:

================
Audience variant
================

Makes a hidden copy of a content element with header and text rewritten for an
audience, for example families with children. The original element stays.

:Place: Content elements :guilabel:`Regular Text Element`,
    :guilabel:`Text & Images` and :guilabel:`Text & Media`, button
    :guilabel:`Create an audience variant` next to the rich text field
:After the installation: Off; an administrator switches it on with
    ``variant.enable``
:Needs: A text model and at least one audience in nr-llm; the extension
    ``contexts`` to show the variant only to its audience
:Setup: :ref:`Configuration of the audience variant <configuration-audience-variant>`

1.  Save the element: the button works with the saved text. In a workspace, an
    element that already has a changed version there has no button
2.  Click :guilabel:`Create an audience variant` (or focus it and press
    :kbd:`Enter` or :kbd:`Space`)
3.  Choose the :guilabel:`Audience` and, if offered, a :guilabel:`Tone of
    voice`, then click :guilabel:`Propose a variant`
4.  Check the proposal: the header (you can change it) and a preview of the
    text. :guilabel:`Propose again` goes back to the choice
5.  With the extension ``contexts``, choose the context the variant is for. In a
    workspace no context can be chosen
6.  Click :guilabel:`Create variant`

..  figure:: /Images/Usage/AudienceVariant.png
    :alt: Panel "Create an audience variant" below the rich text field: header
          and text of the proposal for families with children, the context
          "Family campaign", and the buttons Create variant, Propose again
          and Cancel
    :class: with-border with-shadow
    :zoom: lightbox

    The proposal for the audience "Families with children".

The variant appears directly after this element, on the same page, **hidden**.
This element is not changed. You can edit the variant's text in the variant
itself (:guilabel:`Open the variant`) before anyone sees it.

With a context, the result offers :guilabel:`Show the variant`: it makes the
variant visible for visitors in that context. With :guilabel:`Hide this
element in that context` ticked (the default), this element is hidden for
them at the same time, so they see the variant instead of it; everyone else
keeps seeing this element.

Without a context, the variant stays hidden and the result says what to
decide: give it a context on its :guilabel:`Contexts` tab, use it to
replace this element, or keep it as a draft. Showing it without a context
would show both elements to every visitor.

The variant does not take over this element's translations: they would
keep the old text. If your site translates saved elements automatically,
it can translate the variant from its new text; otherwise translate it in
the :guilabel:`Layout` module before you hide this element in the
context. :guilabel:`Show the variant` shows its translations with it. A
connected translation gets no variant; the dialog says so. The audiences are the ones your administrator defined;
the Cowriter does not decide who belongs to them. Each proposal counts
against your AI budget.
