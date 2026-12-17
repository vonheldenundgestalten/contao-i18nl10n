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

use Contao\CoreBundle\InsertTag\InsertTagParser;
use Contao\PageModel;
use Contao\StringUtil;
use Contao\System;

/**
 * Translates navigation items.
 *
 * Used by the nav_i18nl10n and nav_l10n templates. The URLs of the items are
 * already localized by the router, so only the labels have to be replaced.
 */
class I18nl10nFrontend
{
    /**
     * Replace title and pageTitle with translated equivalents and keep
     * untranslated items.
     */
    public function l10nNavItems(array $items): array
    {
        return $this->i18nl10nNavItems($items, true);
    }

    /**
     * Replace title and pageTitle with translated equivalents.
     *
     * @param bool $blnUseFallback Keep the original item if no translation is found
     */
    public function i18nl10nNavItems(array $items, bool $blnUseFallback = false): array
    {
        if (!$items) {
            return [];
        }

        $page = $GLOBALS['objPage'] ?? null;

        if (!$page instanceof PageModel) {
            return $items;
        }

        /** @var I18nl10n $i18nl10n */
        $i18nl10n = System::getContainer()->get('verstaerker_i18nl10n.i18nl10n');
        $language = (string) $page->language;
        $preview = $i18nl10n->isPreviewMode();
        $result = [];

        // Default language: only show items that are published in the default language
        if ($language === $page->rootLanguage) {
            foreach ($items as $item) {
                if (!$blnUseFallback && !$preview && empty($item['i18nl10n_published'])) {
                    continue;
                }

                $result[] = $item;
            }

            return $result;
        }

        foreach ($items as $item) {
            $row = isset($item['id']) ? $i18nl10n->findLocalization((int) $item['id'], $language, !$blnUseFallback && !$preview) : null;

            if (null === $row) {
                if ($blnUseFallback) {
                    $result[] = $item;
                }

                continue;
            }

            if ('redirect' === ($item['type'] ?? null) && $row['url']) {
                $item['href'] = StringUtil::specialchars(System::getContainer()->get(InsertTagParser::class)->replaceInline((string) $row['url']));
            }

            $item['alias'] = $row['alias'] ?: ($item['alias'] ?? '');
            $item['language'] = $row['language'];
            $item['title'] = StringUtil::specialchars($row['title'], true);
            $item['pageTitle'] = StringUtil::specialchars($row['pageTitle'] ?: $row['title'], true);
            $item['link'] = $row['title'];
            $item['description'] = str_replace(["\n", "\r"], [' ', ''], (string) $row['description']);

            $result[] = $item;
        }

        return $result;
    }
}
