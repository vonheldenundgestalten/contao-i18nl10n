<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\InsertTag;

use Contao\CoreBundle\DependencyInjection\Attribute\AsInsertTag;
use Contao\CoreBundle\InsertTag\InsertTagResult;
use Contao\CoreBundle\InsertTag\OutputType;
use Contao\CoreBundle\InsertTag\ResolvedInsertTag;
use Contao\CoreBundle\InsertTag\Resolver\InsertTagResolverNestedResolvedInterface;
use Contao\PageModel;
use Contao\StringUtil;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingExceptionInterface;
use Verstaerker\I18nl10nBundle\Classes\I18nl10n;
use Verstaerker\I18nl10nBundle\Routing\I18nl10nUrlGenerator;
use Verstaerker\I18nl10nBundle\Routing\LanguageContext;

/**
 * {{i18nl10n::link::<page id>}} - a link to the localization of a page in the current language.
 */
#[AsInsertTag('i18nl10n')]
class I18nl10nInsertTag implements InsertTagResolverNestedResolvedInterface
{
    public function __construct(
        private readonly I18nl10n $i18nl10n,
        private readonly I18nl10nUrlGenerator $urlGenerator,
        private readonly LanguageContext $languageContext,
    ) {
    }

    public function __invoke(ResolvedInsertTag $insertTag): InsertTagResult
    {
        if ('link' !== $insertTag->getParameters()->get(0)) {
            return new InsertTagResult('');
        }

        $page = PageModel::findWithDetails($insertTag->getParameters()->get(1));

        if (!$page instanceof PageModel) {
            return new InsertTagResult('');
        }

        $language = $this->languageContext->getCurrentLanguage() ?? (string) $page->rootLanguage;
        $localized = $this->i18nl10n->findPublishedL10nPage($page->cloneDetached(), $language);

        if (null === $localized) {
            return new InsertTagResult('');
        }

        try {
            $url = $this->urlGenerator->generate($page, $language);
        } catch (RoutingExceptionInterface) {
            return new InsertTagResult('');
        }

        return new InsertTagResult(
            \sprintf(
                '<a href="%s" title="%s"%s>%s</a>',
                StringUtil::specialchars($url),
                StringUtil::specialchars($localized->pageTitle ?: $localized->title),
                $localized->target ? ' target="_blank" rel="noreferrer noopener"' : '',
                StringUtil::specialchars($localized->title),
            ),
            OutputType::html,
        );
    }
}
