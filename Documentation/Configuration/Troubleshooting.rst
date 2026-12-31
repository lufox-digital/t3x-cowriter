.. SPDX-License-Identifier: GPL-3.0-or-later
.. SPDX-FileCopyrightText: Lufox Digital GmbH

..  include:: /Includes.rst.txt

..  _configuration-troubleshooting:

===============
Troubleshooting
===============

Start with the module :guilabel:`AI` > :guilabel:`Cowriter`
(:ref:`overview <usage-overview>`): it names for each function what is missing.

A Cowriter button is missing in the toolbar
===========================================

*   No Cowriter button at all: the field uses another RTE preset, see
    :ref:`configuration-rte`
*   Only some buttons: your preset lists its own ``toolbar.items`` without them
*   No button for images or inline suggestions: the function is off, see
    :ref:`configuration-extension-settings`

Translation not working
=======================

If the translation shows "Translation failed", check:

1.  An LLM configuration is active, marked as default and not limited to backend
    groups in :guilabel:`AI` > :guilabel:`Setup` > :guilabel:`Configurations`
2.  The provider's API key is valid and not expired
3.  The model of this configuration has the capability ``chat``
4.  Check the TYPO3 system log for detailed error messages

An answer is stopped with a reason
==================================

A term list or another guardrail of the LLM extension can stop an answer. The
editor sees the reason in place of the answer, and in the dialog the previous
answer stays in place. Their own text stays untouched on every route. The list
that stopped it is named in the message: change it under
:guilabel:`AI` > :guilabel:`Authoring` > :guilabel:`Term Lists`.

No tasks configured
===================

The tasks menu shows "No tasks configured", or the writing dialog lists only
:guilabel:`Custom instruction`:

1.  Create at least one task, see :ref:`configuration-tasks`
2.  Check under :guilabel:`AI` > :guilabel:`Authoring` > :guilabel:`Tasks` that the
    task is active and has the category ``content``
3.  Reload the page in the browser to refresh the list

API key rejected
================

If you see "The LLM provider rejected the API key":

1.  Check the provider configuration in the LLM module
2.  Verify the API key is correct and has not been revoked
3.  Some providers require specific permissions or billing setup

The credit for the AI service is used up
========================================

"The credit for the AI service is used up, or a spending limit is reached": the
AI provider refuses the requests of its account. Waiting does not help. Add
credit or raise the spending limit in the account at the provider; the module
:guilabel:`AI` > :guilabel:`Setup` > :guilabel:`Providers` shows which provider is
used. This is not the AI budget of an editor, which TYPO3 counts itself.

The message needs a release of the LLM extension that reports used-up credit. With
an older one the editor sees a general error message.

Rate limit exceeded
===================

The Cowriter allows 20 requests per minute per backend user. If you
hit the limit, wait a moment and try again. The ``Retry-After``
response header indicates when the limit resets.

"No image selected" for an alternative text
===========================================

Click the image so that it has a frame, then click the button. A text cursor beside
the image or in its caption is not enough.

"This image cannot be sent to the model"
========================================

The file is no PNG, JPEG, WebP, GIF or AVIF file, or the image processing of TYPO3
cannot create a copy. Test it with the card :guilabel:`Image Processing` of the
module :guilabel:`System` > :guilabel:`Environment` (TYPO3 14) or
:guilabel:`Admin Tools` > :guilabel:`Environment` (TYPO3 13).

TYPO3 remembers a failed attempt and does not process the file again. After a
repair, remove the processed files with the card
:guilabel:`Remove Temporary Assets` of the module :guilabel:`Maintenance`, which
stands beside :guilabel:`Environment`.

"Invalid task execution request"
================================

The writing dialog refuses a text of more than 32,768 characters including its
HTML. Select a part of the text, or shorten it.
