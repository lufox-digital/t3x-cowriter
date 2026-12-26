.. SPDX-License-Identifier: GPL-3.0-or-later
.. SPDX-FileCopyrightText: Lufox Digital GmbH

..  include:: /Includes.rst.txt

..  _usage-field-suggestions:

=================
Field suggestions
=================

Suggests values for plain text fields of pages and content elements: titles, URL
segment, SEO and social media texts, headers. You ask for one field, or for all
fields of the record at once.

:Place: Record form: light bulb button :guilabel:`Suggest values with AI` next to a
    field, and :guilabel:`Suggest values for all fields with AI` in the document
    header
:After the installation: On
:Needs: A text model; for the SEO and social media fields the system extension
    ``seo``
:Setup: :ref:`Configuration of the field suggestions <configuration-field-suggestions>`

Suggestions for one field
=========================

The light bulb button sits next to these fields:

*   Page properties, :guilabel:`General`: :guilabel:`Page title`
    (``pages.title``), :guilabel:`URL Segment` (``pages.slug``),
    :guilabel:`Alternative Navigation Title` (``pages.nav_title``) and
    :guilabel:`Subtitle` (``pages.subtitle``)
*   Page properties, :guilabel:`SEO`: :guilabel:`Title for search engines`
    (``pages.seo_title``) and :guilabel:`Description for search engines`
    (``pages.description``)
*   Page properties, :guilabel:`Social Media`: :guilabel:`Open Graph Title`,
    :guilabel:`Open Graph Description`, :guilabel:`X / Twitter Title` and
    :guilabel:`X / Twitter Description` (``pages.og_title``,
    ``pages.og_description``, ``pages.twitter_title``,
    ``pages.twitter_description``)
*   Page properties, :guilabel:`Metadata`: :guilabel:`Abstract`
    (``pages.abstract``) and :guilabel:`Keywords` (``pages.keywords``)
*   Content elements: :guilabel:`Header` and :guilabel:`Subheader`
    (``tt_content.header``, ``tt_content.subheader``)

Tabs and labels are those of TYPO3 14.3 with the system extension ``seo``;
other versions may place a field on another tab.

The SEO and social media fields exist only with the system extension
``seo``. Administrators can change the list, see
:ref:`configuration-field-suggestions`.

1.  Click the light bulb button next to the field (or focus it and press
    :kbd:`Enter` or :kbd:`Space`)
2.  The suggestions appear in a list below the field; by default there
    are three
3.  Click a suggestion (or move to it with the arrow keys and press
    :kbd:`Enter`) to insert it into the field; the cursor moves into the
    field
4.  Save the record to keep the value

..  figure:: /Images/Usage/FieldSuggestionsSeoTitle.png
    :alt: Page properties, SEO tab: three AI suggestions listed below the
          Title for search engines field, with a close button, the closed
          section "About this suggestion" and a status line under the list
    :class: with-border with-shadow
    :zoom: lightbox

    The suggestion list below :guilabel:`Title for search engines`: three
    suggestions to pick from and the status line that announces them.

Nothing is saved automatically: a picked suggestion only changes the form,
exactly as if you had typed it, and :kbd:`Escape` closes the list without
changing anything.

The suggestions are generated from:

*   the page title,
*   the current value of the field, including text you typed but have not
    saved yet,
*   the other text fields of the record you may see (for a content element
    its header and text, so a headline describes the element and not the
    whole page; for a page its descriptive fields),
*   for a content element, the descriptive fields of its page you may see:
    navigation title, subtitle, abstract, description, keywords, the SEO
    and social media titles and descriptions, and other page fields with
    the light bulb button,
*   the text of the content elements on the page,
*   the title of the parent page and the titles of up to five neighbouring
    pages (pages on the same level).

Only visible pages you may see in the page tree are named: hidden,
scheduled and deleted pages, folders, menu separators and the recycler
never are. Titles are taken in the language of the record where the page
has a visible translation; for a translated content element the page title
and page fields come from the page translation too. In a workspace, pages
and content elements are read as they look in your workspace; drafts of
other workspaces are never used. The data sent is limited in size, see
:ref:`configuration-field-suggestions-context`. Which of these sources went
into a suggestion is listed under :ref:`usage-about`.

Each field gets its own instruction and length limit, and a suggestion
longer than the limit is shortened at a word boundary before you see it:

=====================================  ===============================================  ==========
Field                                  What the AI writes                               At most
=====================================  ===============================================  ==========
Page title                             The page topic, without the site name            70
Navigation title                       1 to 3 words for menus                           30
Subtitle                               One phrase that adds to the title                120
Abstract                               1 to 3 sentences for teasers and page lists      500
Title for search engines               The topic first, without the site name           60
Description                            One or two sentences for search result snippets  160
Keywords                               3 to 8 comma-separated keywords                  255
Open Graph / X title                   A catchy title for link previews                 70
Open Graph / X description             One or two sentences for link previews           200
URL segment                            1 to 5 words for the last path segment           60
Content element header                 What the element is about                        80
Content element subheader              One phrase that adds to the header               120
Other configured fields                A value for the field, named by its label        255
=====================================  ===============================================  ==========

A lower ``max`` in the field's TCA wins over these numbers. For the URL
segment the AI only proposes the words of the last path segment. TYPO3
adds the parent page path and turns the words into a valid URL segment.
It checks that the URL segment is unique the same way as for a segment
you type in.

The button only appears for fields you may edit (a read-only field shows
no button), and the server checks
your permissions again for every request: you need write access to the
table, access to the field if it is an exclude field, and edit rights on
the page (for a new page: the right to create pages below the parent
page).

Categories are not filled by the button. For tags, use the
:guilabel:`Keywords` suggestions and copy the terms you want to use.
Alternative texts of images are not suggested here, because the text model
never sees the image.

..  _usage-field-overview:

Suggestions for all fields at once
==================================

The **Suggest values for all fields with AI** button in the document header
of the record form (next to :guilabel:`Save` and :guilabel:`Close`) reviews
every field of the record that has the light bulb button in one go. It
appears only when one record is open and the form shows at least one such field
you may edit. The URL segment of the root page of a site gets no suggestion.

1.  Click the button (or move to it with :kbd:`Tab` and press :kbd:`Enter`
    or :kbd:`Space`)
2.  A dialog lists the fields in a table: the field, its current value
    (including text you typed but have not saved yet), the suggestion and
    the reason for it. While the AI works, :guilabel:`Apply selected` is
    disabled and a status line says so; when the list is there, the cursor
    is on the first checkbox (on the table caption when no change is
    suggested at all)
3.  Where a change is suggested, the row has a checked checkbox and the
    suggestion in a text field you can edit; editing a suggestion checks its
    box again. Where the current value is already good, the row says
    :guilabel:`No change suggested` and gives the reason
4.  Uncheck the values you do not want and click
    :guilabel:`Apply selected`
5.  The checked values are written into the form fields and the form is
    marked as changed; a notification says how many values were applied
6.  Review the values and save the record

..  figure:: /Images/Usage/FieldOverviewDialog.png
    :alt: Dialog "AI suggestions for all fields" over the page properties:
          a table with the columns Apply, Field, Current value, Suggestion
          and Reason; checked rows with an editable suggestion for the page
          title, navigation title, subtitle and the SEO and Open Graph
          fields, one row "No change suggested" for the URL segment, and
          the buttons Cancel and Apply selected
    :class: with-border with-shadow
    :zoom: lightbox

    The overview of all fields: each suggestion with its reason, checked
    where a change is suggested. Long texts get a text area.

:guilabel:`Cancel`, :kbd:`Escape` or the close button leave the form as it
was. Nothing is saved until you save the record.

The values follow the same instructions and length limits as the light bulb
button next to a single field (:ref:`usage-field-suggestions`), and the
values and reasons are written in the language of the record. The server
checks every field: a field you may not edit is left out of the request,
and every value is shortened to the field's limit before you see it. Text
from the AI is always shown and inserted as plain text.

Below the table, :ref:`usage-about` names the model and the context the
review was based on; the overview sends the same sources as a single field.

The whole review is **one request**: it counts once against your rate limit
of 20 requests per minute and is one call to the AI (nr-llm), however many
fields it covers; two calls when the answer does not have the expected
format and nr-llm asks the model once more to repair it. Both count
against the AI budget. That call sends the context once and is larger than
a single-field request, so it uses more tokens than one suggestion for one
field.
