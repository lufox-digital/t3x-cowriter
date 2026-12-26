.. SPDX-License-Identifier: GPL-3.0-or-later
.. SPDX-FileCopyrightText: Lufox Digital GmbH

..  include:: /Includes.rst.txt

..  _usage-dialog:

==============
Writing dialog
==============

The writing dialog writes, revises, shortens or extends text and shows the
result before anything changes in your text. It runs prepared tasks, your saved
prompts or your own instruction.

:Place: Toolbar of the rich text editor, button
    :guilabel:`Cowriter - AI text completion` (typewriter)
:After the installation: Appears when the :ref:`RTE preset <configuration-rte>` is
    set
:Needs: A text model and at least one :ref:`content task <configuration-tasks>`
:Setup: :ref:`Configuration of the writing dialog <configuration-dialog>`

1.  Open a content element and place the cursor in its rich text field
2.  Select the text you want to work on, or select nothing to use the whole text
3.  Click the Cowriter button; the dialog opens
4.  Choose a task or write an instruction, and click :guilabel:`Execute`
5.  Read the result and click :guilabel:`Insert`

..  figure:: /Images/Usage/WritingDialog.png
    :alt: Dialog "Cowriter" with the menus Task, LLM configuration, Context scope,
          Audience, Tone of voice, Length and Versions, the instruction on the
          left, a three-sentence teaser as the result on the right, and the
          buttons Cancel, Reset, Execute and Insert
    :class: with-border with-shadow
    :zoom: lightbox

    The task "Summarise for a teaser" with a finished result.

What you can set
================

**Task**
    Choose one of the tasks your administrator set up, for example "Summarise
    for a teaser". The description below the menu says what the task does. Its
    instruction appears in the field :guilabel:`Instruction`, where you can
    change it for this request. :guilabel:`Custom instruction` starts with an
    empty field.

**Saved prompts**
    Below the instruction, :guilabel:`Save as prompt` stores the current
    instruction under a title. Your prompts appear in the task list under
    :guilabel:`My prompts`; choosing one fills the instruction, and
    :guilabel:`Delete prompt` next to the description removes it. With
    :guilabel:`Share with other editors`, other editors find the prompt
    under :guilabel:`Shared prompts` once an administrator has approved it
    (:ref:`configuration-saved-prompts`). Until then your list marks it
    "awaiting approval". A saved prompt runs as a custom instruction.

**LLM configuration**
    Choose which :ref:`LLM configuration <nrllm:configuration-llm>` runs the
    task. The first option, "Task setting", keeps the configuration the task
    names. When the task names none, the option reads "Site setting or
    default": the configuration the record's site names in its settings runs
    (:ref:`nrllm:administration-site-settings`), and without one the default
    configuration. A site setting that names a configuration that does not
    exist or is inactive stops the task with a message instead of using the
    default. Only this dialog does this, and only for a saved record.
    For a record that is still new, for field suggestions and for
    translations, the default runs. The list shows only the
    configurations your backend groups may use; a configuration restricted
    to other groups is neither listed nor accepted. The picker appears once
    the list has loaded and stays hidden when there is nothing to choose.

**Audience, tone of voice and length** (optional)
    Pick an audience and a tone of voice from the prompt snippets the
    administrator maintains in nr-llm, and a length step from
    :guilabel:`Much shorter` to :guilabel:`Much longer`. They apply to this
    request only. When the page TSconfig sets a target length for the
    content element's type, the length step scales that target, and the
    result shows the word count next to it
    (:ref:`configuration-style`).

**Versions**
    Ask for one, two or three versions. With more than one, a choice above
    the result switches between them, and :guilabel:`Insert` takes the one
    shown. Several versions arrive together, not while they are written.

**Tools** (off by default)
    With :guilabel:`Let the AI look up content with tools that change
    nothing`, the model may call the nr-llm tools that run without an
    approval, for example to search the site's content, before it answers.
    A tool of the site that changes content needs an approval in nr-llm,
    and the dialog has no step to give one, so it is not offered. A tool
    from a remote MCP server is judged by what its operator declares: only
    one declared as needing approval is left out. Which tools a
    backend user may use is set in nr-llm; with none left, the task runs
    without tools. The answer is not streamed and comes as one version;
    the result line names the number of tool steps.

**Context scope**
    Control how much context the AI receives:

    *   **Selection** — only the highlighted text (pre-selected when
        you have a selection)
    *   **Full content** — the entire editor content. It needs an empty
        selection: while text is selected, the AI receives only the
        selection (`issue 338 <https://github.com/lufox-digital/t3x-cowriter/issues/338>`__).
    *   **Content element** — header, subheader and text of this element
    *   **Page content** — the same three fields of up to 50 visible elements
        on the page
    *   **Parent page** / **Grandparent page** — also the content of the page
        above, or of the two pages above

    The last four need a saved content element and are disabled when the
    record cannot be detected.

**Reference pages** (optional)
    Add up to 10 pages whose content the AI receives as reference material.
    Search by title or UID, and enter how the page relates to your text, for
    example "style guide". Reference pages are used only with the scopes
    :guilabel:`Content element`, :guilabel:`Page content`,
    :guilabel:`Parent page` and :guilabel:`Grandparent page`. With
    :guilabel:`Selection` and :guilabel:`Full content` they are ignored
    (`issue 335 <https://github.com/lufox-digital/t3x-cowriter/issues/335>`__).

**Instruction**
    The instruction the AI follows. Change it or add rules for this request,
    for example "Keep sentences short".

**Execute and preview**
    Click :guilabel:`Execute` to send the request to the LLM. The answer
    appears in the preview while the model writes it; when it is
    complete, the preview shows the final text with the model name. You
    can then:

    *   Click :guilabel:`Insert` to put the result into the editor. It
        replaces the text you had selected. Without a selection it goes to
        the cursor, and the existing text stays.
    *   Click :guilabel:`Reset` to clear the result and adjust settings
    *   Click :guilabel:`Execute` again to refine the result (the
        previous output becomes the new input)
    *   Click :guilabel:`Cancel` to discard

    When a rule of nr-llm, such as a term list, comments on an answer, a
    warning stands above the result. When a rule stops an answer, the reason
    appears in its place. :guilabel:`Debug info` below the result shows the
    model and the instruction that was sent, and for a request with tools
    also the number of tokens.

**Your AI usage**
    Below the result, :guilabel:`Your AI usage` opens a table of your own
    requests, tokens and cost today and this month, read from nr-llm. With
    a :ref:`personal budget <nrllm:administration-user-budgets>`, each
    value shows the limit next to it ("12 of 50") and a bar; without one,
    the table says that no personal limit is set and still counts your
    requests. Cost is an estimate in USD. Today counts from 00:00, this
    month from the first day of the month, both in server time. The table
    is read again after every request.

**Budget refusal**
    When a limit is used up, the request is refused. The preview names
    the limit, for example "This limit is used up: your daily cost.", and
    :guilabel:`Your AI usage` opens. A limit of an LLM configuration
    applies to all users of that configuration together. The same message
    appears for translation, alt text and field suggestions.

..  _usage-tasks-menu:

Tasks menu
==========

The button :guilabel:`Cowriter - Tasks` (document icon) lists the same tasks as the
dialog. A click on a task opens the dialog with this task chosen; check the
instruction and click :guilabel:`Execute`. The list is loaded once per editing
session: reload the page to see a new task.

Known limits
============

*   The text for the model can have up to 32,768 characters including its HTML.
    The dialog refuses a longer text: select a part of it.
*   In a **saved** record of another table than content elements and pages, for
    example a news record or an accordion item, the dialog answers "Invalid
    task execution request." (`issue 334 <https://github.com/lufox-digital/t3x-cowriter/issues/334>`__). Translation and inline suggestions
    work there.
*   Without an active content task the dialog shows only the notice "No tasks
    configured", also for your own instruction and saved prompts
    (`issue 337 <https://github.com/lufox-digital/t3x-cowriter/issues/337>`__).
