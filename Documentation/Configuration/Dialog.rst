.. SPDX-License-Identifier: GPL-3.0-or-later
.. SPDX-FileCopyrightText: Lufox Digital GmbH

..  include:: /Includes.rst.txt

..  _configuration-dialog:

==============
Writing dialog
==============

The :ref:`writing dialog <usage-dialog>` needs the
:ref:`RTE preset <configuration-rte>`. This page describes its optional parts. The
:ref:`content tasks <configuration-tasks>` have a section of their own.

..  _configuration-saved-prompts:

Saved prompts
=============

Editors save prompts from the Cowriter dialog
(:ref:`usage <usage-dialog>`). The records are stored in the table
``tx_cowriter_prompt`` on the root level (page 0), one owner each; an
editor can have up to 100. Only the owner sees an unshared prompt and
only the owner deletes one in the dialog.

..  confval:: prompts.sharedNeedApproval
    :name: t3-cowriter-prompts-sharedNeedApproval
    :type: boolean
    :default: ``1``

    With the setting on, a shared prompt reaches other editors only after
    an administrator approves it: on the root level (page 0) of the module
    :guilabel:`Content` > :guilabel:`Records` (TYPO3 14) or :guilabel:`Web` >
    :guilabel:`List` (TYPO3 13), open the :guilabel:`Cowriter prompt` record and set
    :guilabel:`Approved for other editors`. A prompt an administrator
    shares is approved when saved. With the setting off, every shared
    prompt is visible at once.

Hiding or deleting the record there takes a prompt away
from every editor, its owner included.

..  _configuration-style:

Audience, tone and target length
================================

The :guilabel:`Audience` and :guilabel:`Tone of voice` selectors in the
Cowriter dialog list the active nr-llm prompt snippets tagged ``audience``
and ``tone_of_voice``. Maintain them in nr-llm under :guilabel:`AI` >
:guilabel:`Authoring`. A selector without snippets is not shown. The pack
*Editorial Starter* (:ref:`configuration-tasks`) creates one of each.

The length step is relative to the input, or to a target length per content
type set in page TSconfig:

..  code-block:: typoscript
    :caption: Page TSconfig

    tx_cowriter.targetLength {
        text = 150
        textmedia = 120
    }

..  confval:: tx_cowriter.targetLength.<CType>
    :name: t3-cowriter-tsconfig-targetLength
    :type: int (words)
    :default: none

    The number of words a content element of this type should have. The
    page of the element decides, so subpages inherit it. With a target,
    the length steps ask for 50, 75, 100, 125 or 150 per cent of it, and the
    dialog shows the word count of the answer next to the target.

Tools
=====

The checkbox :guilabel:`Let the AI look up content with tools that change nothing`
offers the model the tools of nr-llm that run without an approval. Which tools a
backend user may use is set in nr-llm; without any, a task runs without tools.
