# Changelog
All notable changes to this project will be documented in this file.

## [3.0.0] - Unreleased
### Changed
- Renamed the package to `vonheldenundgestalten/contao-i18nl10n` (replaces `magmell-agentur/contao-i18nl10n`). The PHP namespace is unchanged.
- Requires Contao 5.7 and PHP 8.3.
- Localized URLs are generated and matched by the Contao routing (page registry, route provider and URL generator decorators) for all three URL modes (parameter, alias and url).
- A request for "/" is redirected to the best matching localization based on the Accept-Language header of the browser (configurable with `verstaerker_i18nl10n.browser_language_redirect`).
- Language permissions are checked by security voters for pages, localizations and content elements.
- Hooks and callbacks are registered as services, the bundle uses the Contao 5 directory structure.
- The localizations field uses the core rowWizard instead of the MultiColumnWizard.
- The insert tag `{{i18nl10n::link::ID}}` is an insert tag service.

### Added
- `hreflang` alternate links for the published languages of a page.
- Localized URLs in the sitemap.

### Removed
- The custom regular page type and the `i18nl10n.js` front end script.
- The removed Contao 4 hooks (`getPageIdFromUrl`, `getRootPageFromUrl`, `generateFrontendUrl`, `getSearchablePages`).

## [Unreleased]
- Switch to "ISO 3166-1 alpha-2" (regional language codes, e.g. de_AT)
- New Sitemap Module
- Do not define page title by page name, when title field is empty
- Define keywords on Multilingual Pages
- Update for set of flags

## [2.0.0-beta2] - 2018-04-19
### Added
- Added more detailed installation instructions including configuration step.

### Changed
- Moved replaceInsertTags hook to its own class.

### Fixed
- Fixed bug in PageI18nl10nRegular.php that prevented ESI tags from getting rendered when cache is active.
- Fixed from asset path for extension's CSS files.

## [2.0.0-beta] - 2018-01-27
### Added
- Tests and lints by @ClaudioDeFacci.

### Changed
- Refactored extension to work in Contao 4.4.7 by @ClaudioDeFacci.
- Created compatibility with PHP 7 by @ClaudioDeFacci.

### Removed
- Removed support for Isotope by @ClaudioDeFacci.

## [1.5] - 2015
### Added
- Define languages based on Contao root site structure settings
- Module to switch languages in frontend
- Compatibility with multidomain environments
- Compatibility with isotope (1.3.1)
- Articles section
    - Define language for each content element
    - Possibility to choose Neutral language (shows for all languages)
    - Filter for specific language content elements
- Multilingual Pages section
    - Define visibility
    - Define titles
    - Define alias
    - Define description
    - Define Localized date and time settings
    - Generate all missing multilingual pages
- Site structure
    - Automatically generate multilingual pages (Publish L10N)
    - Button for editing the Multilingual pages (doesn't work, just links to MP section)
