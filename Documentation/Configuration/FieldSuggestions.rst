.. SPDX-License-Identifier: GPL-3.0-or-later
.. SPDX-FileCopyrightText: Lufox Digital GmbH

..  include:: /Includes.rst.txt

..  _configuration-field-suggestions:

=================
Field suggestions
=================

The :ref:`field suggestions <usage-field-suggestions>` are on after the installation
and need only a default LLM configuration in nr-llm. The fields that get the light
bulb button are set in the
:ref:`extension configuration <configuration-extension-settings>`:

..  confval:: fieldSuggestions.fields
    :name: t3-cowriter-fieldSuggestions-fields
    :type: string
    :default: ``default``

    Comma-separated list of ``table.field``. The entry ``default`` stands
    for the built-in set, so ``default,tx_news_domain_model_news.teaser``
    adds a field and still gets the fields later versions add to the set.
    The built-in set is the short text an editor writes about a page or a
    content element:

    ``pages``
        ``title``, ``nav_title``, ``subtitle``, ``abstract``,
        ``seo_title``, ``description``, ``keywords``, ``og_title``,
        ``og_description``, ``twitter_title``, ``twitter_description``,
        ``slug``

    ``tt_content``
        ``header``, ``subheader``

    A field that does not exist is skipped, so the SEO and social media
    fields only get the button when the system extension ``seo`` is
    installed. An empty value switches the button off.

    The value ``pages.seo_title,pages.description,pages.keywords,pages.slug``
    (the default up to version 3.19, which TYPO3 has written into
    :file:`settings.php` of most installations) is read as ``default``. To
    keep exactly those four fields, list them in another order.

    Only fields that hold prose get the button, whatever the list says:
    single-line text, plain-text areas and slug fields. Skipped are rich
    text fields (they have the Cowriter toolbar in CKEditor), also when only
    a record type switches the editor on (``tt_content.bodytext``); fields
    with a ``renderType`` (code editor, table wizard); fields with a value
    picker (``pages.target``); read-only fields; and fields with an ``eval``
    rule for identifiers or numbers (``int``, ``num``, ``is_in``,
    ``nospace``, ``alphanum`` and the like, ``pages.cache_tags``). Email,
    link, number, date, password, colour, select and check fields have
    other TCA types and are never supported.

    Not in the built-in set, on purpose:

    *   ``pages.author``, ``pages.author_email``, ``pages.target``,
        ``pages.cache_tags`` and ``pages.TSconfig`` hold names, addresses,
        identifiers or code, not text about the page.
    *   ``sys_file_reference.alternative`` and ``sys_file_metadata.alternative``:
        the text model never sees the image, so it would invent an
        alternative text.
    *   The other fields of ``sys_file_reference`` (``title``,
        ``description``) are switched off until the editor ticks the
        override box next to them, and describe the image as well.
    *   ``sys_file_metadata`` lives on the root level and is protected by
        file mounts, not by page permissions; the button would refuse every
        editor who is not an administrator.

    There is no wildcard such as ``pages.*``: the TCA type alone does not
    tell prose from identifiers (``pages.author`` and ``pages.target`` are
    plain text fields), so every field is chosen by name.

..  confval:: fieldSuggestions.count
    :name: t3-cowriter-fieldSuggestions-count
    :type: int
    :default: ``3``

    How many suggestions the button asks for, from 1 to 5. The server
    treats it as the upper bound: a request for more is answered with this
    many.

The same list decides which fields the
:ref:`overview of all fields <usage-field-overview>` reviews: its button
appears in the document header of a form with one record and at least one of
these fields the editor may edit. ``fieldSuggestions.count`` does not apply there;
the overview asks for one value per field. A review of all fields is one
request against the rate limit and one call to the language model; two
when the answer has to be repaired (nr-llm asks the model once more when
the answer does not match the expected format). Both calls count against
the nr-llm budget.

The overview asks for enough output tokens for every field at its full
length plus a reason of up to 240 characters, at 1.5 characters per token,
plus 2048 tokens for models that think before they answer: about 5,600
tokens for the twelve page fields of the built-in set. 1.5 characters per
token is low for German or English text and leaves room for Chinese,
Japanese, Korean and Thai, which take about one to two characters per
token. The value is an upper limit, not a price: only the tokens the
model writes are billed. The ``max_tokens`` of the nr-llm configuration
still applies when it is higher, nr-llm caps the value at the model's
maximum output when the model's limit is known, and with
``max_tokens = 0`` the model's maximum applies unchanged. A configuration
limit of 1000 tokens, nr-llm's default, would cut off the answer for a
whole page, which then cannot be read. A model that thinks longer than
2048 tokens, or a script that needs more than one token per character,
needs a higher ``max_tokens`` in its nr-llm configuration.

The list is extension configuration rather than page TSconfig because the
button is added to the TCA, which is the same for the whole installation.
After changing either setting, flush the caches so the TCA is rebuilt.

..  _configuration-field-suggestions-context:

What a suggestion request sends
===============================

The light bulb button and the overview of all fields send the same record
data, read on the server with the editor's permissions
(:ref:`usage-field-suggestions` lists the sources). These limits are fixed:

*   Each text field of the record or of its page: up to 1000 characters.
*   The page content: the header and text of up to 50 visible content
    elements, up to 6000 characters together.
*   The page fields are chosen by name: ``nav_title``, ``subtitle``,
    ``abstract``, ``seo_title``, ``description``, ``keywords``,
    ``og_title``, ``og_description``, ``twitter_title``,
    ``twitter_description``, plus page fields from
    ``fieldSuggestions.fields``. An exclude field is sent only to an
    editor who has access to it. Another plain text field, such as
    ``author``, is sent only when you add it to the setting. ``author_email``,
    ``target``, ``cache_tags`` and ``TSconfig`` are never sent.
*   Neighbouring pages: the titles of up to five visible pages on the same
    level, of the first 100 subpages of the parent, that the editor may
    see. Folders (doktype 254), menu separators (199) and the recycler
    (255) are skipped, as is a parent page of these types.
*   All record data together: up to 16,000 characters (about 4,000 to
    8,000 tokens). When the data is longer, the server leaves out, in this
    order, the titles of neighbouring pages, the parent page title, the
    end of the page content, the page fields and the record's other
    fields, until it fits. A source left out completely keeps its heading
    with "(left out for length)", so the AI does not take the page for one
    without content or neighbours. The values of the fields the AI works on
    are never cut; each value an editor sends is limited to 2000
    characters, and the overview takes at most 30 fields.

Everything sent stays fenced as data: the model is told to ignore
instructions written inside it. The section
:ref:`About this suggestion <usage-about>` tells editors which sources a
request used and shows these limits.

The image dialog asks the server for a proposal of the description
(route ``tx_cowriter_image_context``). The proposal is built from the
record's header, its page title and the first 300 characters of its text;
no model is asked for it, and the request does not count against the rate
limit. It uses the same permission checks as a field suggestion and gives a
record the editor may not edit, or one that does not exist, an empty
proposal.
