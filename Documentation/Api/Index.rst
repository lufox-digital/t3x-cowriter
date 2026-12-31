.. SPDX-License-Identifier: GPL-3.0-or-later
.. SPDX-FileCopyrightText: Lufox Digital GmbH

..  include:: /Includes.rst.txt

.. _api:

=============
API Reference
=============

The extension registers 29 AJAX routes under ``/typo3/ajax/cowriter/``. All of them
need an authenticated backend session and the token that TYPO3 adds to the URL of
a route. They serve the JavaScript of the extension; the list of all routes with
their controllers is in
`docs/ARCHITECTURE.md
<https://github.com/lufox-digital/t3x-cowriter/blob/main/docs/ARCHITECTURE.md>`__.

This page describes the routes that a script of your own can use. The user
interface of the extension does not call the routes marked with *not used by the
user interface*.

.. contents::
   :local:

Common response format
======================

All endpoints except the two streaming routes return JSON with a ``success``
boolean. On error, an ``error`` string describes the problem.

Responses of routes that count against the rate limit carry these headers. Not
counted are ``configurations``, ``style-options``, ``tasks``, ``context``,
``page-search``, ``budget-status``, ``image-context``, ``presentation-switch`` and
``variant-show``. Two kinds of answers have no such headers: the refusal of a
malformed request by ``chat`` (400), and the errors that ``stream`` sends as
Server-Sent Events. A 429 for the rate limit always has them.

*   ``X-RateLimit-Limit`` — maximum requests per window
*   ``X-RateLimit-Remaining`` — requests remaining in current window
*   ``Retry-After`` — seconds until reset (only on HTTP 429)

Completion endpoints
====================

.. _api-complete:

POST /cowriter/complete
-----------------------

Generate a completion from a prompt using the default or specified
LLM configuration. Not used by the user interface.

**Request body:**

.. code-block:: json

    {
        "prompt": "Write an introduction about TYPO3",
        "configuration": "openai-default"
    }

**Response (200):**

.. code-block:: json

    {
        "success": true,
        "content": "TYPO3 is a powerful...",
        "model": "gpt-5.2",
        "finishReason": "stop",
        "wasTruncated": false,
        "wasFiltered": false,
        "usage": {
            "promptTokens": 50,
            "completionTokens": 120,
            "totalTokens": 170
        }
    }

.. _api-stream:

POST /cowriter/stream
---------------------

Return a completion in the format of Server-Sent Events (SSE). Same request format
as ``/cowriter/complete``. The server collects all chunks and sends them when the
answer is complete. The route ``/cowriter/task-stream`` sends them while the model
writes. Not used by the user interface.

Returns ``text/event-stream`` with JSON chunks:

.. code-block:: text

    data: {"content": "TYPO3 "}
    data: {"content": "is a "}
    data: {"content": "powerful..."}
    data: {"done": true, "model": "gpt-5.2"}

.. _api-task-execute:

POST /cowriter/task-execute
---------------------------

Execute a predefined task with context assembly.

**Request body:**

.. code-block:: json

    {
        "taskUid": 12,
        "instruction": "Improve this text",
        "context": "<p>Current editor content</p>",
        "contextType": "content_element",
        "contextScope": "element",
        "recordContext": {"table": "tt_content", "uid": 123, "field": "bodytext"},
        "configuration": "openai-default",
        "referencePages": [
            {"pid": 42, "relation": "style guide"}
        ]
    }

``taskUid`` is the ``tx_nrllm_task`` record uid. ``contextType`` is one of
``selection`` or ``content_element``; ``contextScope`` is one of ``selection``,
``text``, ``element``, ``page``, ``ancestors_1``, ``ancestors_2``. The last four need
a ``recordContext`` of the table ``tt_content`` or ``pages``, and they read only
content elements. With the other scopes, ``recordContext`` is optional and accepts
every table; the site of the record selects the LLM configuration.
Reference pages are read with every scope and need no ``recordContext``.

Optional fields are ``audience`` and ``tone`` (uid of a prompt snippet), ``length``
(-2 to 2), ``variants`` (1 to 3), ``useTools`` (boolean) and
``editorCapabilities`` (text). ``/cowriter/task-stream`` takes the same request,
answers with Server-Sent Events and ignores ``variants`` and ``useTools``. A refusal
before the stream starts, for example an invalid request or a used-up budget, is a
JSON response as described above. The provider is called after the stream has
started, so its failure arrives as an event with ``error``, used-up credit with
``creditExhausted`` too, and the HTTP status stays 200.

Translation
===========

.. _api-translate:

POST /cowriter/translate
------------------------

Translate text to a target language.

**Request body:**

.. code-block:: json

    {
        "text": "Hello world",
        "targetLanguage": "de",
        "formality": "formal",
        "domain": "technical",
        "configuration": "claude-fast"
    }

``formality`` defaults to ``"default"``, ``domain`` defaults to
``"general"``. ``configuration`` is optional; with it, the language model of this
configuration translates, also when DeepL supports the language.

**Response (200):**

.. code-block:: json

    {
        "success": true,
        "translation": "Hallo Welt",
        "sourceLanguage": "en",
        "confidence": 0.95,
        "usage": {
            "promptTokens": 30,
            "completionTokens": 10,
            "totalTokens": 40
        }
    }

When a specialized translator such as DeepL translates, the answer has the field
``translator`` and no ``usage``.

Vision / Alt text
=================

.. _api-vision:

POST /cowriter/vision
---------------------

Analyze an image and generate descriptive alt text.

**Request body:**

.. code-block:: json

    {
        "imageUrl": "https://example.com/photo.jpg",
        "prompt": "Generate a concise, descriptive alt text for this image."
    }

``imageUrl`` is an absolute URL or a data URI. With ``fileUid``, the uid of a file
in ``sys_file``, the server reads this file and does not use ``imageUrl``. It answers
with status 403 when the file is missing, when it lies outside of a storage, or when
the user may not read it. It answers with 422 when the file is no image that can be
sent. One of the two fields is required.

Without ``prompt``, the :ref:`configured instruction <configuration-alt-text>` is
used. The optional ``recordContext`` sets the language of the answer.

**Response (200):**

.. code-block:: json

    {
        "success": true,
        "altText": "A red bicycle parked against a brick wall",
        "model": "gpt-5.2",
        "confidence": 0.92,
        "usage": {
            "promptTokens": 200,
            "completionTokens": 15,
            "totalTokens": 215
        }
    }

Templates
=========

.. _api-templates:

GET /cowriter/templates
-----------------------

List the active tasks of all categories. Not used by the user interface; the tasks
menu reads ``/cowriter/tasks``, which returns the tasks of the category ``content``.

**Response (200):**

.. code-block:: json

    {
        "success": true,
        "templates": [
            {
                "identifier": "improve-text",
                "name": "Improve Text",
                "description": "Enhance readability and quality",
                "category": "content"
            }
        ]
    }

Tool calling
============

.. _api-tools:

POST /cowriter/tools
--------------------

Run a prompt that may call the tools of nr-llm. Not used by the user interface.

**Request body:**

.. code-block:: json

    {
        "prompt": "Which pages mention the ferry?"
    }

``tools`` is an optional array with the names of nr-llm tools. Without it, the model
may use all tools that are enabled in nr-llm for this backend user.

**Response (200):**

.. code-block:: json

    {
        "success": true,
        "content": "Two pages mention the ferry...",
        "iterations": 2,
        "truncated": false,
        "usage": {
            "promptTokens": 100,
            "completionTokens": 50,
            "totalTokens": 150
        }
    }

Configurations
==============

.. _api-configurations:

GET /cowriter/configurations
----------------------------

List active LLM configurations available for selection.

**Response (200):**

.. code-block:: json

    {
        "success": true,
        "configurations": [
            {
                "identifier": "openai-default",
                "name": "OpenAI GPT-5.2",
                "isDefault": true
            }
        ]
    }

Error responses
===============

All endpoints use standard HTTP status codes:

*   **400** — invalid JSON, missing required fields, or a field that is too long
*   **403** — the function is off, the image file is missing, or the backend user may
    not use the configuration, the record or the image file
*   **404** — the task or the configuration does not exist
*   **409** — the LLM configuration of the task or of the site cannot be used, a tool
    asked for an approval, the list of saved prompts is full, or (tabs or accordion,
    audience variant) the record changed since the proposal or has translations that
    prevent the step
*   **422** — the text is empty, too short or too long, the file is no image that can
    be sent, or the field is the URL segment of the root page of a site
*   **429** — rate limit exceeded (with ``Retry-After``), the AI budget is used up
    (with ``budgetExceeded`` in the answer), or the credit of the AI provider is used
    up or its spending limit is reached (with ``creditExhausted`` in the answer; the
    same request is refused until an administrator acts). ``/cowriter/task-stream``
    reports used-up credit in an event instead
*   **500**, **502** — the request to the language model failed

.. code-block:: json

    {
        "success": false,
        "error": "Missing text or targetLanguage parameter."
    }
