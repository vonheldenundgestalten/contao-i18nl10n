
# Contao Multilingual Pages [i18nl10n]

![build status](status.svg)
[![Contao 4 compatible](https://img.shields.io/badge/Contao%205.7-compatible-orange.svg?style=flat-square&logo=data%3Aimage%2Fsvg%2Bxml%3Bbase64%2CPD94bWwgdmVyc2lvbj0iMS4wIiBlbmNvZGluZz0idXRmLTgiPz48IURPQ1RZUEUgc3ZnIFBVQkxJQyAiLS8vVzNDLy9EVEQgU1ZHIDEuMS8vRU4iICJodHRwOi8vd3d3LnczLm9yZy9HcmFwaGljcy9TVkcvMS4xL0RURC9zdmcxMS5kdGQiPjxzdmcgdmVyc2lvbj0iMS4xIiBpZD0iRWJlbmVfMSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIiB4bWxuczp4bGluaz0iaHR0cDovL3d3dy53My5vcmcvMTk5OS94bGluayIgeD0iMHB4IiB5PSIwcHgiIHdpZHRoPSIxNHB4IiBoZWlnaHQ9IjEyLjIzcHgiIHZpZXdCb3g9IjI0LjExNiAyMS4wNDMgMTQgMTIuMjMiIGVuYWJsZS1iYWNrZ3JvdW5kPSJuZXcgMjQuMTE2IDIxLjA0MyAxNCAxMi4yMyIgeG1sOnNwYWNlPSJwcmVzZXJ2ZSI%2BPHBhdGggZmlsbD0iI0ZGRkZGRiIgZD0iTTI1LjA0MiwyMS4wNDNjLTAuNTExLDAtMC45MjUsMC40MTQtMC45MjYsMC45MjR2MTAuMzgxYzAuMDAxLDAuNTExLDAuNDE2LDAuOTI1LDAuOTI2LDAuOTI1SDM3LjE5YzAuNTA5LDAsMC45MjMtMC40MTEsMC45MjYtMC45MjFWMjEuOTY4YzAtMC41MTEtMC40MTUtMC45MjUtMC45MjYtMC45MjRIMjUuMDQyeiIvPjxwYXRoIGZpbGw9IiNGNDdDMDAiIGQ9Ik0yNS4zNjEsMjguNDZjMC4zOTIsMS44MjMsMC43MTgsMy41NiwxLjg2LDQuODFoLTIuMTc5Yy0wLjUwOSwwLTAuOTIzLTAuNDExLTAuOTI2LTAuOTIxVjIxLjk2OGMwLjAwMS0wLjUxMSwwLjQxNi0wLjkyNCwwLjkyNi0wLjkyNGgxLjU3NGMtMC4zODQsMC4zNS0wLjcyMSwwLjc0OC0xLjAwMiwxLjE4NEMyNC4zNjksMjQuMTM2LDI0Ljg4MSwyNi4yMTcsMjUuMzYxLDI4LjQ2eiBNMzcuMTksMjEuMDQzaC0yLjQ3YzAuNTg0LDAuNTg1LDEuMDc4LDEuMzQyLDEuNDUsMi4yODRsLTMuNzU1LDAuNzkyYy0wLjQxMi0wLjc4OS0xLjAzNy0xLjQ0NS0yLjI2MS0xLjE4N2MtMC42NzUsMC4xNDMtMS4xMjMsMC41MjEtMS4zMjEsMC45MzZjLTAuMjQ0LDAuNTExLTAuMzY0LDEuMDg0LDAuMjE5LDMuODA4YzAuNTgzLDIuNzI0LDAuOTI3LDMuMTk4LDEuMzU4LDMuNTY2YzAuMzUxLDAuMjk4LDAuOTE2LDAuNDY0LDEuNTkxLDAuMzIxYzEuMjI1LTAuMjU4LDEuNTI2LTEuMTEsMS41OC0xLjk5N2wzLjc1NS0wLjc5M2MwLjA4OCwxLjk0Mi0wLjUxMywzLjQ0OS0xLjU3NCw0LjQ5MWgxLjQyOGMwLjUwOSwwLDAuOTIzLTAuNDExLDAuOTI2LTAuOTIxVjIxLjk2OEMzOC4xMTYsMjEuNDU2LDM3LjcwMSwyMS4wNDMsMzcuMTksMjEuMDQzeiIvPjwvc3ZnPg%3D%3D)](https://contao.org/)
[![packagist](https://img.shields.io/packagist/vpre/vonheldenundgestalten/contao-i18nl10n.svg?style=flat-square)](https://packagist.org/packages/vonheldenundgestalten/contao-i18nl10n)
[![packagist](https://img.shields.io/packagist/v/vonheldenundgestalten/contao-i18nl10n.svg?style=flat-square)](https://packagist.org/packages/vonheldenundgestalten/contao-i18nl10n)
[![License](https://img.shields.io/badge/License-LGPL%20v3-blue.svg?style=flat-square)](http://www.gnu.org/licenses/lgpl-3.0)

**Warning: This Extension is in beta status. DO NOT USE IT ON ANY PRODUCTIVE ENVIRONMENT!**


![i18nl10n Logo](i18nl10n-logo_v2.png)


## About
A module to handle localizations for Contao 5.

By default Contao handles multiple languages by duplicating page trees for
each language (in Contao's Site Structure).
If you have many pages and languages it can become a lot of work to handle
your content and to keep them in sync. Especially, when the content is
similar across languages.
This extension is for you!

The pages are localized in "Layout › Multilingual pages" and every content
element of an article gets a language (or none, then it is shown in every
language).


## System requirements
* PHP 8.3 or newer
* [Contao 5.7](https://github.com/contao/core-bundle)

Contao 4 is supported by the 2.x versions of this extension.


## Installation

### 1. Install package
```sh
$ composer require vonheldenundgestalten/contao-i18nl10n
```

### 2. Update database
Run `vendor/bin/contao-console contao:migrate` (or use the Contao Manager)
afterwards.

### 3. Define the languages
Edit the root page of your website and add the languages under
"i18nl10n settings". The language of the root page is the default language.

### 4. Set URL settings
Open the Contao back end and go to "System › Settings".
Under "Add language to URL" select the way the language is added to your URLs:

| Mode      | Default language     | Other languages         |
|-----------|----------------------|-------------------------|
| parameter | `/ueber-uns.html`    | `/about-us.html?language=en` |
| alias     | `/ueber-uns.html`    | `/about-us.en.html`     |
| url       | `/ueber-uns.html`    | `/en/about-us.html`     |

The localized alias of a page is used for its URL. A request for `/` is
redirected to the best matching localization if the browser does not accept
the default language. This can be disabled in `config/config.yaml`:

```yaml
verstaerker_i18nl10n:
    browser_language_redirect: false
```

### 5. Permissions
Allow the editable languages in the user or user group settings
("Editable languages"). `*` is needed to edit language-independent content
elements. Administrators can always edit every language.


## Upgrading from version 2 (Contao 4)
* The package was renamed from `magmell-agentur/contao-i18nl10n` to
  `vonheldenundgestalten/contao-i18nl10n`. Replace it in your `composer.json`:
  `composer remove magmell-agentur/contao-i18nl10n` and
  `composer require vonheldenundgestalten/contao-i18nl10n`. The PHP namespace
  (`Verstaerker\I18nl10nBundle`), the asset path
  (`bundles/verstaerkeri18nl10n`) and the configuration key
  (`verstaerker_i18nl10n`) are unchanged.
* The settings, the pages, the localizations and the language of the content
  elements are kept, run `contao:migrate` after the update.
* The `i18nl10n_localizations` field now uses the core `rowWizard` widget, the
  MultiColumnWizard extension is no longer required. The stored data is
  compatible.
* Custom templates of the language selection have to use `$item['href']`
  instead of building the URL themselves.
* The custom page type and the front end JavaScript (`i18nl10n.js`) have been
  removed, localization is done by the routing of Contao.


## Documentation:
**Contao 3**: https://github.com/exploreimpact/contao-i18nl10n/wiki  
Note: Most configuration instructions still match for newer Contao versions.
  
For changes made in the past please look into [CHANGELOG.md](CHANGELOG.md).


## Team
**Entwicklung**:  
Claudio De Facci  
<http://exploreimpact.de>  
<claudio@exploreimpact.de>  
  
**Projekt Management**:  
internetinnovations GmbH  
<http://internetinnovations.de>  
<info@internetinnovations.de>  
