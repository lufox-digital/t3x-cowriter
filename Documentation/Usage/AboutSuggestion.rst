.. SPDX-License-Identifier: GPL-3.0-or-later
.. SPDX-FileCopyrightText: Lufox Digital GmbH

..  include:: /Includes.rst.txt

..  _usage-about:

=====================
About this suggestion
=====================

The collapsed section :guilabel:`About this suggestion` shows where a suggestion
comes from: which model answered and which data it received. It stands at the end
of the field suggestions, the overview of all fields, the image dialog, the
proposal for tabs or an accordion and the proposal of an audience variant. The
writing dialog shows the model below the result and has a section
:guilabel:`Debug info` instead.

Open the section with a click, or move to it with :kbd:`Tab` and press
:kbd:`Enter` or :kbd:`Space`. It shows:

*   :guilabel:`Created by`: the Cowriter extension and the feature
*   :guilabel:`nr-llm configuration`: the configuration that answered
    (name and identifier)
*   :guilabel:`Model`: the model and provider that answered, as nr-llm
    reports them, or "not reported by nr-llm"
*   :guilabel:`Context sent to the model`: the sources of the request as a
    list of names and counts, for example "Page title", "12 page fields",
    "Content of 5 elements", "Title of the parent page", "Titles of 3
    neighbouring pages". The list never repeats the data itself. It is
    counted after the size limit, so a source that was cut off is not
    listed.
*   :guilabel:`Current settings`: the feature, the fields with suggestions
    you may edit, the number of suggestions and the limits (requests per
    minute, size of the page content and of all data, number of
    neighbouring pages). For images: the image model and where it is set.
*   :guilabel:`Change the settings`: links to the Cowriter extension
    configuration (for system maintainers, who may open the
    :guilabel:`Settings` module) and to the nr-llm configuration record
    (for administrators). The links open in a new window, so the record
    you edit stays open.

Nothing in the section is information you could not see otherwise: the
configuration is one you may use, the fields are fields you may edit. The
provider's address, keys and other configurations are never shown.

..  figure:: /Images/Usage/AboutThisSuggestion.png
    :alt: The list of AI suggestions below the Header field of a content
          element, with the opened section "About this suggestion": the
          extension and feature, the nr-llm configuration, the model, the
          list of context sources sent and the current settings
    :class: with-border with-shadow
    :zoom: lightbox

    :guilabel:`About this suggestion` below the field suggestions of a
    content element header.
