<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\Routing;

use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\InsertTag\InsertTagParser;
use Contao\CoreBundle\Routing\Page\PageRoute;
use Contao\PageModel;
use Symfony\Cmf\Component\Routing\RouteObjectInterface;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Verstaerker\I18nl10nBundle\Classes\I18nl10n;

/**
 * Generates page URLs for an explicit language.
 *
 * Regular URL generation (navigation, links, insert tags, …) is localized
 * automatically for the language of the current request. Use this service
 * if the URL of another language is needed, e.g. for a language switcher,
 * hreflang links or the sitemap.
 */
class I18nl10nUrlGenerator
{
    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly I18nl10nPageRegistry $pageRegistry,
        private readonly LanguageContext $languageContext,
        private readonly UrlGeneratorInterface $router,
        private readonly InsertTagParser $insertTagParser,
        private readonly I18nl10n $i18nl10n,
    ) {
    }

    /**
     * @param string|null $language   The target language (defaults to the current or the default language)
     * @param array       $parameters Route parameters, e.g. ['parameters' => '/my-news-alias']
     *
     * @throws RouteNotFoundException
     */
    public function generate(PageModel $page, string|null $language = null, array $parameters = [], int $referenceType = UrlGeneratorInterface::ABSOLUTE_PATH): string
    {
        $this->framework->initialize();

        $page->loadDetails();
        $language ??= $this->languageContext->getCurrentLanguage() ?? (string) $page->rootLanguage;

        return $this->languageContext->runWithLanguage(
            $language,
            function () use ($page, $language, $parameters, $referenceType): string {
                $target = $this->resolveTarget($page, $language);

                if (\is_string($target)) {
                    return $target;
                }

                // The parameters belong to the original page only
                if ($target !== $page) {
                    $parameters = [];
                }

                return $this->router->generate(
                    PageRoute::PAGE_BASED_ROUTE_NAME,
                    [...$parameters, RouteObjectInterface::ROUTE_OBJECT => $this->pageRegistry->getRoute($target)],
                    $referenceType,
                );
            },
        );
    }

    /**
     * Resolve root, forward and redirect pages.
     */
    private function resolveTarget(PageModel $page, string $language): PageModel|string
    {
        $pageAdapter = $this->framework->getAdapter(PageModel::class);
        $visited = [];

        while (true) {
            if (isset($visited[$page->id])) {
                throw new RouteNotFoundException(\sprintf('Circular reference while generating the URL for page ID %s.', $page->id));
            }

            $visited[$page->id] = true;

            switch ($page->type) {
                case 'root':
                    $next = $pageAdapter->findFirstPublishedByPid($page->id);
                    break;

                case 'forward':
                    $next = $page->jumpTo
                        ? $pageAdapter->findById($page->jumpTo)
                        : $pageAdapter->findFirstPublishedRegularByPid($page->id);
                    break;

                case 'redirect':
                    $url = $page->url;

                    if ($language !== $page->rootLanguage && ($row = $this->i18nl10n->findLocalization((int) $page->id, $language)) && $row['url']) {
                        $url = $row['url'];
                    }

                    return $this->insertTagParser->replaceInline((string) $url);

                default:
                    return $page;
            }

            if (!$next instanceof PageModel) {
                throw new RouteNotFoundException(\sprintf('No target page found for page ID %s.', $page->id));
            }

            $page = $next;
            $page->loadDetails();
        }
    }
}
