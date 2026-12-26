.. SPDX-License-Identifier: GPL-3.0-or-later
.. SPDX-FileCopyrightText: Lufox Digital GmbH

..  include:: /Includes.rst.txt

..  _usage-inline-suggestions:

==================
Inline suggestions
==================

Proposes how your sentence goes on while you write.

:Place: Rich text editor, at the end of a paragraph or heading; switch
    :guilabel:`Cowriter - Inline suggestions` in the toolbar
:After the installation: Off; an administrator switches it on with
    ``inlineSuggestions.enable``
:Needs: The :ref:`RTE preset <configuration-rte>` and a text model, best a fast one
:Setup: :ref:`Configuration of the inline suggestions <configuration-inline-suggestions>`

1.  Write at the end of a paragraph and pause
2.  After a moment a suggestion appears as grey text after the cursor
3.  Press :kbd:`Tab` to insert it, or keep typing to ignore it

..  figure:: /Images/Usage/InlineSuggestion.png
    :alt: Rich text field: after the typed words "If you arrive by train,
          you can pick up your bike" the rest of the sentence appears in grey
    :class: with-border with-shadow
    :zoom: lightbox

    The grey part is the suggestion. It is not part of the text yet.

:kbd:`Escape`, any other key, a click or leaving the editor removes the
suggestion. Nothing is inserted unless you press :kbd:`Tab`, and the grey
text is never saved. :kbd:`Tab` inserts the suggestion only while one is
shown; otherwise it works as usual. A :kbd:`Tab` pressed within a moment
of the suggestion appearing also works as usual and removes the
suggestion. To leave the field while a suggestion is shown, press
:kbd:`Escape`, then :kbd:`Tab`. :kbd:`Ctrl+Z` takes an inserted suggestion
back.

Suggestions appear only at the end of a paragraph or heading with enough
text (by default 30 characters), never in list items or table cells, and
never while text is selected. A screen reader announces "Suggestion
available, press Tab to accept" with the suggestion.

The button :guilabel:`Cowriter - Inline suggestions` in the toolbar switches suggestions off
for you and on again, in every rich text field of the backend; your choice
is kept in this browser. Each suggestion
counts against your AI budget, also one you do not take.
