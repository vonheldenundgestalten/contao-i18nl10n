<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;

/**
 * Restricts the search to the current language.
 *
 * Each indexed page gets an "i18nl10n::<language>" token, which the search
 * module adds to the keywords. The mod_search_i18nl10n template hides it.
 */
class SearchListener
{
    #[AsHook('indexPage')]
    public function onIndexPage(string &$content, array $data, array &$set): void
    {
        if (!empty($data['language'])) {
            $content .= ' i18nl10n::'.$data['language'].' ';
        }
    }

    #[AsHook('customizeSearch')]
    public function onCustomizeSearch(array &$pageIds, string &$keywords, string $queryType, bool $fuzzy): void
    {
        $page = $GLOBALS['objPage'] ?? null;
        $language = $page?->language ?: ($GLOBALS['TL_LANGUAGE'] ?? '');

        if ('' !== $language) {
            $keywords .= ' i18nl10n::'.$language;
        }
    }
}
