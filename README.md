<!-- SPDX-License-Identifier: GPL-3.0-or-later -->
<!-- SPDX-FileCopyrightText: Lufox Digital GmbH -->
# AI Cowriter for TYPO3

<!-- CI/Quality -->
[![CI](https://github.com/lufox-digital/t3x-cowriter/actions/workflows/ci.yml/badge.svg)](https://github.com/lufox-digital/t3x-cowriter/actions/workflows/ci.yml)
[![codecov](https://codecov.io/gh/lufox-digital/t3x-cowriter/graph/badge.svg)](https://codecov.io/gh/lufox-digital/t3x-cowriter)

<!-- Security -->
[![OpenSSF Scorecard](https://api.securityscorecards.dev/projects/github.com/lufox-digital/t3x-cowriter/badge)](https://securityscorecards.dev/viewer/?uri=github.com/lufox-digital/t3x-cowriter)
[![OpenSSF Best Practices](https://www.bestpractices.dev/projects/11853/badge)](https://www.bestpractices.dev/projects/11853)
[![SLSA 3](https://slsa.dev/images/gh-badge-level3.svg)](https://slsa.dev)

<!-- Standards -->
[![PHPStan](https://img.shields.io/badge/PHPStan-level%2010-brightgreen.svg)](https://phpstan.org/)
[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-blue.svg)](https://www.php.net/)
[![TYPO3 v13](https://img.shields.io/badge/TYPO3-v13-orange.svg)](https://typo3.org/)
[![TYPO3 v14](https://img.shields.io/badge/TYPO3-v14-orange.svg)](https://typo3.org/)
[![License: GPL v3](https://img.shields.io/badge/License-GPL_v3-blue.svg)](https://www.gnu.org/licenses/gpl-3.0.en.html)
[![Latest Release](https://img.shields.io/github/v/release/lufox-digital/t3x-cowriter)](https://github.com/lufox-digital/t3x-cowriter/releases)
[![Contributor Covenant](https://img.shields.io/badge/Contributor%20Covenant-3.0-4baaaa.svg)](CODE_OF_CONDUCT.md)

<!-- TYPO3 TER -->
![Composer](https://typo3-badges.dev/badge/t3_cowriter/composer/shields.svg)
![Downloads](https://typo3-badges.dev/badge/t3_cowriter/downloads/shields.svg)
![Extension](https://typo3-badges.dev/badge/t3_cowriter/extension/shields.svg)
![Stability](https://typo3-badges.dev/badge/t3_cowriter/stability/shields.svg)
![TYPO3](https://typo3-badges.dev/badge/t3_cowriter/typo3/shields.svg)
![Version](https://typo3-badges.dev/badge/t3_cowriter/version/shields.svg)

AI Cowriter helps the editors of a TYPO3 website write, revise and translate content with AI. It also works outside the rich text editor: it suggests page titles, URL segments, SEO and social media texts. Image generation, tabs or accordions made from a long text, and variants of a content element for an audience can be switched on.

The extension proposes, the editor decides what is saved. All requests go through [LLM Foundation (nr_llm)](https://github.com/lufox-digital/t3x-nr-llm), which holds the providers, API keys, models and budgets.

**[Read the manual](https://docs.typo3.org/p/netresearch/t3-cowriter/main/en-us/)**

![Dialog "AI suggestions for all fields": a table with the fields of a page, their current values, an editable suggestion and the reason for each](Documentation/Images/Usage/FieldOverviewDialog.png)

## Functions

| Function | Place | After the installation | Also needs |
|---|---|---|---|
| [Suggestions for one field](Documentation/Usage/FieldSuggestions.rst): titles, URL segment, SEO and social media texts, headers | Next to the field | On | |
| [Suggestions for all fields](Documentation/Usage/FieldSuggestions.rst) of a record, each with a reason | Document header of the record form | On | |
| [Writing dialog](Documentation/Usage/Dialog.rst): write, revise, shorten, extend with tasks, saved prompts or an own instruction | Rich text editor | With the RTE preset | Content tasks are optional |
| [Translation](Documentation/Usage/Translation.rst) of the selected text | Rich text editor | With the RTE preset | DeepL is optional |
| [Alternative texts](Documentation/Usage/AltText.rst) for images in the text | Rich text editor | With the RTE preset | A model that reads images, and an RTE preset with the plugin of [rte_ckeditor_image](https://github.com/lufox-digital/t3x-rte_ckeditor_image) |
| [Image generation](Documentation/Usage/Images.rst) | Rich text editor, file fields | Off (`image.enable`) | An OpenAI API key; in the rich text editor also an RTE preset with the plugin of [rte_ckeditor_image](https://github.com/lufox-digital/t3x-rte_ckeditor_image) |
| [Inline suggestions](Documentation/Usage/InlineSuggestions.rst) while you type | Rich text editor | Off (`inlineSuggestions.enable`) | The RTE preset |
| [Tabs or accordion](Documentation/Usage/TabsAccordion.rst) from a long text | Content elements with text | Off (`presentation.enable`) | [bootstrap_package](https://github.com/benjaminkott/bootstrap_package) |
| [Audience variant](Documentation/Usage/AudienceVariant.rst) of a content element | Content elements with text | Off (`variant.enable`) | An audience in nr_llm; [contexts](https://github.com/lufox-digital/t3x-contexts) to show the variant only to its audience |
| [Overview module](Documentation/Usage/Overview.rst): readiness, usage, budget | **AI > Cowriter** | On for administrators | |

Every function needs nr_llm, and most need a default LLM configuration there. Image generation, tabs made from headings, translation by DeepL, and tasks with a configuration of their own work without it. The buttons of the rich text editor also appear in the [Visual Editor](https://github.com/FriendsOfTYPO3/visual_editor).

## Requirements

- TYPO3 13.4 LTS or 14.3 LTS, installed with Composer
- PHP 8.2 to 8.6
- [netresearch/nr-llm](https://github.com/lufox-digital/t3x-nr-llm) 0.43.9 to 0.55

## Quick start

1. Install the packages:

   ```bash
   composer require netresearch/t3-cowriter
   vendor/bin/typo3 extension:setup
   ```

2. Open **AI > Setup** in the backend and run the setup wizard. Then open **AI > Setup > Configurations** and set the new configuration as default. The field suggestions work from now on.
3. Create the content tasks for the writing dialog:

   ```bash
   vendor/bin/typo3 nrllm:usecasepack:install editorial-starter
   ```

4. Show the buttons in the rich text editor with this line in the Page TSconfig of the root page:

   ```typoscript
   RTE.default.preset = cowriter
   ```

5. Open **AI > Cowriter** to see which functions are ready and what is missing. The tasks of step 3 show "Not checked": their configuration chooses the model for each request.

To add the buttons to an RTE preset of your own, and for the settings of each function, see [Configuration](Documentation/Configuration/Index.rst).

## Security

API keys stay in nr_llm and never reach the browser. All routes need a backend session, and the server checks the permissions of the backend user. What is sent to a provider, how an answer enters the editor, and the threat model are in [docs/SECURITY-ASSURANCE.md](docs/SECURITY-ASSURANCE.md).

## Development

```bash
composer install   # also provides the shared make targets
make ci            # needs Docker or Podman: lint, PHPStan, code style, Rector, unit and functional tests
ddev start && ddev install-v14
```

The components and routes are described in [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md). See [CONTRIBUTING.md](CONTRIBUTING.md) before you open a pull request, and [CHANGELOG.md](CHANGELOG.md) for the changes of each version.

## License

GNU General Public License v3.0 or later, see [LICENSE](LICENSE).

## Contact

[Lufox Digital GmbH](https://www.lufox.de/) - Your TYPO3 and eCommerce experts.

> [Twitter](https://twitter.com/netresearch) | [LinkedIn](https://www.linkedin.com/company/netresearch/) | [GitHub](https://github.com/lufox-digital)
