.. SPDX-License-Identifier: GPL-3.0-or-later
.. SPDX-FileCopyrightText: Lufox Digital GmbH

..  include:: /Includes.rst.txt

..  _installation:

============
Installation
============

1. Install the packages
=======================

..  code-block:: bash

    composer require netresearch/t3-cowriter
    vendor/bin/typo3 extension:setup

Composer also installs ``nr_llm`` (:ref:`manual <nrllm:start>`), and
``extension:setup`` creates the database tables.

Composer is required, because ``nr_llm`` supports only
:ref:`Composer installations <nrllm:installation-manual>`.

2. Connect an AI provider
=========================

1.  Open :guilabel:`AI` > :guilabel:`Setup` and start the setup wizard, the first
    entry. It creates a provider, its models and an LLM configuration.
2.  Open :guilabel:`AI` > :guilabel:`Setup` > :guilabel:`Configurations` and set the
    new configuration as default. The wizard does not do this.

See :ref:`configuration-provider` for the providers and for the steps by hand.

The field suggestions in page properties and content elements work from now on.

3. Create the content tasks
===========================

The writing dialog works with an own instruction. Tasks give the editors prepared
instructions. This command creates ten:

..  code-block:: bash

    vendor/bin/typo3 nrllm:usecasepack:install editorial-starter

See :ref:`configuration-tasks` for tasks of your own.

4. Show the buttons in the rich text editor
===========================================

Add this line to the Page TSconfig of your root page:

..  code-block:: typoscript

    RTE.default.preset = cowriter

See :ref:`configuration-rte` if you have an RTE preset of your own.

Check the result
================

Open the module :guilabel:`AI` > :guilabel:`Cowriter`. Its table
:guilabel:`Readiness` says for each function whether it can run and what is
missing. The row :guilabel:`Tasks` shows :guilabel:`Not checked` after step 3, because
the configuration of the pack chooses its model for each request. Then switch on the functions you want in the
:ref:`extension configuration <configuration-extension-settings>`.

Version matrix
==============

==============  =======================  ================
Extension       TYPO3                    PHP
==============  =======================  ================
3.x             13.4 LTS, 14.3 LTS       8.2 - 8.6
2.x             12.4 LTS, 13.4 LTS       8.2 - 8.4
1.x             9.5 LTS to 11.5 LTS      as TYPO3
==============  =======================  ================

Migration to 3.x
================

Version 3.0.0 introduces significant architectural changes:

1.  **Install nr-llm extension**: The LLM provider abstraction is now handled
    by the separate :ref:`nr-llm extension <nrllm:start>`.

2.  **Configure providers in nr-llm**: API keys and provider settings are
    now managed through the :ref:`nr-llm configuration <nrllm:configuration>`.

3.  **Remove old configuration**: The old ``apiKey`` and ``model`` settings
    in the t3_cowriter extension are no longer used.

API keys are stored on the server and no longer reach the browser.
