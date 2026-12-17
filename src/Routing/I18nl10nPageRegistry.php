<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\Routing;

use Contao\CoreBundle\Routing\Page\ContentCompositionInterface;
use Contao\CoreBundle\Routing\Page\DynamicRouteInterface;
use Contao\CoreBundle\Routing\Page\PageRegistry;
use Contao\CoreBundle\Routing\Page\PageRoute;
use Contao\CoreBundle\Routing\Page\RouteConfig;
use Contao\CoreBundle\Routing\Page\UnroutablePageRouteCompiler;
use Contao\CoreBundle\Util\LocaleUtil;
use Contao\PageModel;
use Doctrine\DBAL\Connection;
use Verstaerker\I18nl10nBundle\Classes\I18nl10n;

/**
 * Decorates the Contao page registry to create localized page routes.
 *
 * Every page URL in Contao 5 is built from the route returned by getRoute().
 * If a localization language is active (see LanguageContext), the route is
 * rewritten to the localized alias and the language is added according to
 * the configured URL mode:
 *
 *  - url:       /en/about-us.html
 *  - alias:     /about-us.en.html
 *  - parameter: /about-us.html?language=en (query added by I18nl10nPageUrlGenerator)
 */
class I18nl10nPageRegistry extends PageRegistry
{
    public function __construct(
        private readonly PageRegistry $inner,
        private readonly I18nl10n $i18nl10n,
        private readonly LanguageContext $languageContext,
        Connection $connection,
    ) {
        parent::__construct($connection);
    }

    public function getRoute(PageModel $pageModel): PageRoute
    {
        $route = $this->inner->getRoute($pageModel);
        $language = $this->languageContext->getCurrentLanguage();

        if (null === $language) {
            return $route;
        }

        return $this->localizeRoute($route, $language);
    }

    /**
     * Get the default (not localized) route of a page.
     */
    public function getDefaultRoute(PageModel $pageModel): PageRoute
    {
        return $this->inner->getRoute($pageModel);
    }

    /**
     * Rewrite a page route for the given language.
     *
     * If $l10nAlias is null, the published localization of the page is looked
     * up. If there is none, the alias of the fallback page is kept (the page
     * is then rendered in the fallback language, like in Contao 4).
     */
    public function localizeRoute(PageRoute $route, string $language, string|null $l10nAlias = null): PageRoute
    {
        if (UnroutablePageRouteCompiler::class === $route->getOption('compiler_class')) {
            return $route;
        }

        $page = $route->getPageModel();
        $languages = $this->i18nl10n->getLanguagesByRootId((int) $page->rootId);

        if (!$languages || $language === $languages['default'] || !\in_array($language, $languages['localizations'], true)) {
            return $route;
        }

        $alias = $l10nAlias ?? $this->i18nl10n->findLocalizedAlias((int) $page->id, $language);
        $path = $route->getOriginalPath();
        $isIndex = false;

        if (null !== $alias) {
            $pageAlias = '/'.($page->alias ?: $page->id);

            if (str_starts_with($path, $pageAlias) && (\strlen($path) === \strlen($pageAlias) || \in_array($path[\strlen($pageAlias)], ['/', '{'], true))) {
                $path = '/'.$alias.substr($path, \strlen($pageAlias));
            }

            $isIndex = 'index' === $alias || '/' === $alias;
        } else {
            $isIndex = 'index' === $page->alias || '/' === $page->alias;
        }

        $route->setDefault('_locale', LocaleUtil::formatAsLocale($language));
        $route->setDefault(LanguageContext::ATTRIBUTE, $language);

        switch ($this->i18nl10n->getUrlMode()) {
            case I18nl10n::URL_MODE_URL:
                $route->setUrlPrefix($language);
                break;

            case I18nl10n::URL_MODE_ALIAS:
                if ($isIndex) {
                    // Put the language into the path, otherwise the page URL
                    // generator would shorten "/index.en.html" to "/"
                    $path = preg_replace('#^/(index|/)#', '/index.'.$language, $path, 1);
                } else {
                    $route->setUrlSuffix('.'.$language.$route->getUrlSuffix());
                }
                break;
        }

        $route->setPath($path);

        return $route;
    }

    public function getPathRegex(): array
    {
        return $this->inner->getPathRegex();
    }

    public function supportsContentComposition(PageModel $pageModel): bool
    {
        return $this->inner->supportsContentComposition($pageModel);
    }

    public function getPageTemplate(PageModel $pageModel): string|null
    {
        return $this->inner->getPageTemplate($pageModel);
    }

    public function getUrlPrefixes(): array
    {
        return $this->inner->getUrlPrefixes();
    }

    public function getUrlSuffixes(): array
    {
        return $this->inner->getUrlSuffixes();
    }

    public function add(string $type, RouteConfig $config, DynamicRouteInterface|null $routeEnhancer = null, ContentCompositionInterface|bool $contentComposition = true): PageRegistry
    {
        $this->inner->add($type, $config, $routeEnhancer, $contentComposition);

        return $this;
    }

    public function remove(string $type): PageRegistry
    {
        $this->inner->remove($type);

        return $this;
    }

    public function keys(): array
    {
        return $this->inner->keys();
    }

    public function isRoutable(PageModel $page): bool
    {
        return $this->inner->isRoutable($page);
    }

    public function getUnroutableTypes(): array
    {
        return $this->inner->getUnroutableTypes();
    }

    public function reset(): void
    {
        $this->inner->reset();
    }
}
