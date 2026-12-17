<?php

declare(strict_types=1);

/**
 * i18nl10n Contao Module
 *
 * The i18nl10n module for Contao allows you to manage multilingual content
 * on the element level rather than with page trees.
 *
 * @copyright   Copyright (c) 2014-2015 Verstärker, Patric Eberle
 * @author      Patric Eberle <line-in@derverstaerker.ch>
 * @package     i18nl10n classes
 * @license     LGPLv3 http://www.gnu.org/licenses/lgpl-3.0.html
 */

namespace Verstaerker\I18nl10nBundle\Classes;

use Contao\BackendUser;
use Contao\Config;
use Contao\CoreBundle\Intl\Locales;
use Contao\CoreBundle\Security\Authentication\Token\TokenChecker;
use Contao\PageModel;
use Contao\StringUtil;
use Contao\System;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Central access to the i18nl10n configuration and localizations.
 *
 * Registered as the "verstaerker_i18nl10n.i18nl10n" service. The static
 * getInstance() method is kept for backwards compatibility with templates
 * and third party code.
 */
class I18nl10n implements ResetInterface
{
    public const URL_MODE_PARAMETER = 'parameter';
    public const URL_MODE_ALIAS = 'alias';
    public const URL_MODE_URL = 'url';

    /**
     * Shared text columns of tl_page and tl_page_i18nl10n.
     */
    private const TEXT_TABLE_FIELDS = [
        'title', 'language', 'pageTitle', 'description', 'url', 'cssClass',
        'dateFormat', 'timeFormat', 'datimFormat', 'start', 'stop',
    ];

    /**
     * Shared meta data columns of tl_page and tl_page_i18nl10n.
     */
    private const META_TABLE_FIELDS = ['id', 'pid', 'sorting', 'tstamp', 'alias', 'i18nl10n_published'];

    private array|null $rootPages = null;

    private array $localizationCache = [];

    public function __construct(
        private readonly Connection $connection,
        private readonly TokenChecker $tokenChecker,
        private readonly Security $security,
        private readonly Locales $locales,
    ) {
    }

    /**
     * Backwards compatible access to the service.
     */
    public static function getInstance(): self
    {
        return System::getContainer()->get('verstaerker_i18nl10n.i18nl10n');
    }

    public function reset(): void
    {
        $this->rootPages = null;
        $this->localizationCache = [];
    }

    /**
     * Get the configured URL mode ("parameter", "alias" or "url").
     */
    public function getUrlMode(): string
    {
        $mode = (string) Config::get('i18nl10n_urlParam');

        return \in_array($mode, [self::URL_MODE_PARAMETER, self::URL_MODE_ALIAS, self::URL_MODE_URL], true)
            ? $mode
            : self::URL_MODE_PARAMETER;
    }

    /**
     * Get table columns.
     */
    public function getTableFields(bool $blnIncludeMeta = false): array
    {
        return $blnIncludeMeta
            ? [...self::TEXT_TABLE_FIELDS, ...self::META_TABLE_FIELDS]
            : self::TEXT_TABLE_FIELDS;
    }

    /**
     * Known unsupported Contao modules (kept for backwards compatibility).
     */
    public function getUnsupportedModules(): array
    {
        return [];
    }

    /**
     * Whether unpublished content should be shown (front end preview).
     */
    public function isPreviewMode(): bool
    {
        return $this->tokenChecker->isPreviewMode();
    }

    /**
     * Find the localization row of a page.
     *
     * @return array<string, mixed>|null
     */
    public function findLocalization(int $pageId, string $language, bool $publishedOnly = true): array|null
    {
        $key = $pageId.'|'.$language.'|'.(int) $publishedOnly;

        if (!\array_key_exists($key, $this->localizationCache)) {
            $sql = 'SELECT * FROM tl_page_i18nl10n WHERE pid = ? AND language = ?';

            if ($publishedOnly) {
                $sql .= ' AND '.$this->getPublishedCondition();
            }

            $row = $this->connection->fetchAssociative($sql.' LIMIT 1', [$pageId, $language]);
            $this->localizationCache[$key] = false !== $row ? $row : null;
        }

        return $this->localizationCache[$key];
    }

    /**
     * Get the localized alias of a page or null if there is none.
     */
    public function findLocalizedAlias(int $pageId, string $language): string|null
    {
        $row = $this->findLocalization($pageId, $language, !$this->isPreviewMode());

        return $row && '' !== (string) $row['alias'] ? (string) $row['alias'] : null;
    }

    /**
     * Get the SQL condition for published localizations.
     */
    public function getPublishedCondition(string $tableAlias = ''): string
    {
        $prefix = '' !== $tableAlias ? $tableAlias.'.' : '';
        $time = time();

        return "({$prefix}start = '' OR {$prefix}start <= $time) AND ({$prefix}stop = '' OR {$prefix}stop > $time) AND {$prefix}i18nl10n_published = '1'";
    }

    /**
     * Get first published localization for given page id and language.
     */
    public function findL10nWithDetails(int|string $intId, string $strLang): PageModel|null
    {
        $page = PageModel::findWithDetails($intId);

        if (null === $page) {
            return null;
        }

        return $this->findPublishedL10nPage($page->cloneDetached(), $strLang);
    }

    /**
     * Find the localization for a given page and replace its text values.
     *
     * The given model is changed. Pass a detached clone if the original values
     * are still needed elsewhere.
     *
     * Returns null if neither the localization nor the fallback page is published.
     */
    public function findPublishedL10nPage(PageModel $objPage, string|null $strLang = null, bool $blnReplaceMetaFields = false): PageModel|null
    {
        $strLang ??= $GLOBALS['TL_LANGUAGE'] ?? null;

        if (!$strLang) {
            return $objPage;
        }

        $objPage->loadDetails();

        // The default language is never localized
        if ($strLang === $objPage->rootLanguage) {
            return $objPage;
        }

        $row = $this->findLocalization((int) $objPage->id, $strLang, !$this->isPreviewMode());

        if (null === $row) {
            // If neither the fallback nor a localization is published, give up
            if (!$objPage->i18nl10n_published && !$this->isPreviewMode()) {
                return null;
            }

            // Keep the current language and flag the fallback
            $objPage->language = $strLang;
            $objPage->useFallbackLanguage = true;

            return $objPage;
        }

        foreach ($this->getTableFields($blnReplaceMetaFields) as $field) {
            if ('' !== (string) ($row[$field] ?? '')) {
                $objPage->{$field} = $row[$field];
            } elseif ('pageTitle' === $field) {
                // If the page title is empty, use the title
                $objPage->pageTitle = $row['title'];
            }
        }

        $objPage->language = $strLang;
        $objPage->l10nAlias = $row['alias'];
        $objPage->useFallbackLanguage = false;

        // Replace the parent page information
        if ($objPage->pid && ($parent = $this->findLocalization((int) $objPage->pid, $strLang, !$this->isPreviewMode()))) {
            $objPage->parentAlias = $parent['alias'];
            $objPage->parentTitle = $parent['title'];
            $objPage->parentPageTitle = $parent['pageTitle'] ?: $parent['title'];
        }

        // Replace the main page information
        if ($objPage->mainId && ($main = $this->findLocalization((int) $objPage->mainId, $strLang, !$this->isPreviewMode()))) {
            $objPage->mainAlias = $main['alias'];
            $objPage->mainTitle = $main['title'];
            $objPage->mainPageTitle = $main['pageTitle'] ?: $main['title'];
        }

        // Replace the root page information (the root language is kept on purpose)
        if ($objPage->rootId && ($root = $this->findLocalization((int) $objPage->rootId, $strLang, !$this->isPreviewMode()))) {
            $objPage->rootTitle = $root['title'];
            $objPage->rootPageTitle = $root['pageTitle'] ?: $root['title'];
        }

        return $objPage;
    }

    /**
     * Get language definition for given page id and table.
     */
    public function getLanguagesByPageId(int|string $intId, string $strTable, bool $blnForCurrentUserOnly = false): array
    {
        if (!\in_array($strTable, ['tl_page_i18nl10n', 'tl_page'], true)) {
            return [];
        }

        $rootId = $this->getRootIdByPageId((int) $intId, $strTable);

        return $rootId ? $this->getLanguagesByRootId($rootId, $blnForCurrentUserOnly) : [];
    }

    /**
     * Get the root page ID by page id and table.
     */
    public function getRootIdByPageId(int|string $intId, string $strTable): int|null
    {
        $intId = (int) $intId;

        if ('tl_page_i18nl10n' === $strTable) {
            $intId = (int) $this->connection->fetchOne('SELECT pid FROM tl_page_i18nl10n WHERE id = ?', [$intId]);
        } elseif ('tl_page' !== $strTable) {
            return null;
        }

        $page = $intId ? PageModel::findWithDetails($intId) : null;

        return $page?->rootId ? (int) $page->rootId : null;
    }

    /**
     * Get language definition by root page ID.
     *
     * @return array{rootId: int, default: string, localizations: list<string>, languages: list<string>}|array{}
     */
    public function getLanguagesByRootId(int|string $intId, bool $blnForCurrentUserOnly = false): array
    {
        foreach ($this->getAllRootPages() as $root) {
            if ((int) $root['id'] === (int) $intId) {
                return $this->mapRootPage($root, $blnForCurrentUserOnly);
            }
        }

        return [];
    }

    /**
     * Get languages by given domain (the first matching root page).
     */
    public function getLanguagesByDomain(string|null $strDomain = null): array
    {
        $strDomain ??= System::getContainer()->get('request_stack')->getCurrentRequest()?->getHost() ?? '';

        $fallback = [];

        foreach ($this->getAllRootPages() as $root) {
            if ($root['dns'] === $strDomain) {
                return $this->mapRootPage($root);
            }

            if ('' === $root['dns'] && !$fallback) {
                $fallback = $this->mapRootPage($root);
            }
        }

        return $fallback;
    }

    /**
     * Get all available languages.
     *
     * @param bool $blnForCurrentUserOnly Only languages for current logged in user will be returned
     * @param bool $blnReturnFlat         Return a flat language array
     */
    public function getAvailableLanguages(bool $blnForCurrentUserOnly = false, bool $blnReturnFlat = false): array
    {
        $arrLanguages = [];

        foreach ($this->getAllRootPages() as $root) {
            $mapped = $this->mapRootPage($root, $blnForCurrentUserOnly);

            if ($blnReturnFlat) {
                $arrLanguages = [...$arrLanguages, ...$mapped['languages']];
            } else {
                $arrLanguages[$root['dns'] ?: '*'] = $mapped;
            }
        }

        if ($blnReturnFlat) {
            $arrLanguages = array_values(array_unique($arrLanguages));
            sort($arrLanguages);
        }

        return $arrLanguages;
    }

    /**
     * Get the localizations of a root page as flat list of language codes.
     *
     * @return list<string>
     */
    public function getLocalizationsOfRoot(array|PageModel $root): array
    {
        $value = $root instanceof PageModel ? $root->i18nl10n_localizations : ($root['i18nl10n_localizations'] ?? null);
        $languages = [];

        foreach (StringUtil::deserialize($value, true) as $localization) {
            if (\is_array($localization) && !empty($localization['language'])) {
                $languages[] = (string) $localization['language'];
            }
        }

        return array_values(array_unique($languages));
    }

    /**
     * Get all root pages of the installation.
     *
     * @return list<array<string, mixed>>
     */
    public function getAllRootPages(): array
    {
        return $this->rootPages ??= $this->connection->fetchAllAssociative(
            "SELECT * FROM tl_page WHERE type = 'root' AND tstamp > 0 ORDER BY sorting",
        );
    }

    /**
     * Count available root pages.
     */
    public function countRootPages(): int
    {
        return \count($this->getAllRootPages());
    }

    /**
     * Get language options for user and group permission.
     */
    public function getLanguageOptionsForUserOrGroup(): array
    {
        $arrMappedLanguages = [];

        foreach ($this->getAvailableLanguages() as $domain => $config) {
            // Create domain identifier
            $arrDomainLanguages = [$config['rootId'].'::*' => '*'];

            foreach ($config['languages'] as $language) {
                $arrDomainLanguages[$config['rootId'].'::'.$language] = $this->getLanguageName($language).' ['.$language.']';
            }

            $arrMappedLanguages[$domain] = $arrDomainLanguages;
        }

        return $arrMappedLanguages;
    }

    /**
     * Get the published language alternatives of a page (excluding its current language).
     *
     * @return list<array<string, mixed>>
     */
    public function getLanguageAlternativesByPage(PageModel $objPage): array
    {
        $objPage->loadDetails();

        $alternatives = [];
        $current = (string) $objPage->language;
        $preview = $this->isPreviewMode();

        // The default language
        if ($current !== $objPage->rootLanguage && ($objPage->i18nl10n_published || $preview)) {
            $alternatives[] = ['pid' => (int) $objPage->id, 'language' => $objPage->rootLanguage, 'isDefault' => true];
        }

        $root = $this->getLanguagesByRootId((int) $objPage->rootId);

        foreach ($root['localizations'] ?? [] as $language) {
            if ($language === $current) {
                continue;
            }

            if ($row = $this->findLocalization((int) $objPage->id, $language, !$preview)) {
                $alternatives[] = [...$row, 'isDefault' => false];
            }
        }

        return $alternatives;
    }

    /**
     * Get the display names of the given languages in their own language.
     *
     * @param list<string>|null $languages
     *
     * @return array<string, string>
     */
    public function getNativeLanguageNames(array|null $languages = null): array
    {
        $languages ??= $this->getAvailableLanguages(false, true);
        $names = [];

        foreach ($languages as $language) {
            $names[$language] = $this->locales->getDisplayNames([$language], $language)[$language] ?? $language;
        }

        return $names;
    }

    /**
     * Get the display name of a language in the current back end/front end language.
     */
    public function getLanguageName(string $language): string
    {
        if ('' === $language) {
            return '';
        }

        return $this->locales->getDisplayNames([$language])[$language] ?? $language;
    }

    /**
     * Get the back end user if there is one.
     */
    public function getBackendUser(): BackendUser|null
    {
        $user = $this->security->getUser();

        return $user instanceof BackendUser ? $user : null;
    }

    /**
     * Check if the current back end user may handle the given language of a root page.
     */
    public function userHasLanguagePermission(int|string $intRootPageId, string $strLanguage): bool
    {
        $user = $this->getBackendUser();

        if (null === $user) {
            return false;
        }

        return $user->isAdmin
            || \in_array($intRootPageId.'::'.$strLanguage, StringUtil::deserialize($user->i18nl10n_languages, true), true);
    }

    /**
     * Get the IDs of all pages (including the root page itself) of a root page.
     *
     * @return list<int>
     */
    public function getPageIdsOfRoot(int $rootId): array
    {
        $ids = [$rootId];
        $pids = [$rootId];

        while ($pids) {
            $pids = array_map('intval', $this->connection->fetchFirstColumn(
                'SELECT id FROM tl_page WHERE pid IN (?)',
                [$pids],
                [ArrayParameterType::INTEGER],
            ));

            $ids = [...$ids, ...$pids];
        }

        return $ids;
    }

    /**
     * Map a root page row to the language definition array.
     */
    private function mapRootPage(array $root, bool $blnForCurrentUserOnly = false): array
    {
        $languages = [
            'rootId' => (int) $root['id'],
            'default' => (string) $root['language'],
            'localizations' => [],
            'languages' => [],
        ];

        if (!$blnForCurrentUserOnly || $this->userHasLanguagePermission($root['id'], (string) $root['language'])) {
            $languages['languages'][] = (string) $root['language'];
        }

        foreach ($this->getLocalizationsOfRoot($root) as $localization) {
            if ($blnForCurrentUserOnly && !$this->userHasLanguagePermission($root['id'], $localization)) {
                continue;
            }

            $languages['localizations'][] = $localization;
            $languages['languages'][] = $localization;
        }

        sort($languages['localizations']);
        sort($languages['languages']);

        return $languages;
    }
}
