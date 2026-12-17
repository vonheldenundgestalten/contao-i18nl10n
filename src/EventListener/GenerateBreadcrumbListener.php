<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\Module;
use Contao\PageModel;
use Contao\StringUtil;
use Verstaerker\I18nl10nBundle\Classes\I18nl10n;

/**
 * Translate the breadcrumb items (the URLs are localized by the router).
 */
#[AsHook('generateBreadcrumb')]
class GenerateBreadcrumbListener
{
    public function __construct(private readonly I18nl10n $i18nl10n)
    {
    }

    public function __invoke(array $items, Module $module): array
    {
        $page = $GLOBALS['objPage'] ?? null;

        if (!$page instanceof PageModel || $page->language === $page->rootLanguage) {
            return $items;
        }

        foreach ($items as $i => $item) {
            $pageId = (int) (($item['isRoot'] ?? false) ? ($item['data']['pid'] ?? 0) : ($item['data']['id'] ?? 0));

            if (!$pageId || !($l10n = $this->i18nl10n->findLocalization($pageId, (string) $page->language, !$this->i18nl10n->isPreviewMode()))) {
                continue;
            }

            if ($l10n['pageTitle']) {
                $items[$i]['title'] = StringUtil::specialchars($l10n['pageTitle'], true);
            }

            if ($l10n['title']) {
                $items[$i]['link'] = StringUtil::specialchars($l10n['title'], true);
            }
        }

        return $items;
    }
}
