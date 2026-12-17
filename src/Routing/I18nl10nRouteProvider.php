<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\Routing;

use Contao\CoreBundle\Exception\NoRootPageFoundException;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Routing\Page\PageRoute;
use Contao\CoreBundle\Util\LocaleUtil;
use Contao\PageModel;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\RedirectController;
use Symfony\Cmf\Component\Routing\RouteProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireServiceClosure;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingExceptionInterface;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Verstaerker\I18nl10nBundle\Classes\I18nl10n;

/**
 * Decorates the Contao route provider to match localized URLs.
 *
 * The localized routes are added in front of the Contao routes, so they win
 * if the same path would be matched by both. They carry the language in the
 * "_i18nl10n_language" and "_locale" defaults.
 */
class I18nl10nRouteProvider implements RouteProviderInterface
{
    private const ROUTE_PATTERN = '/^tl_page\.(\d+)\.i18nl10n\.([a-zA-Z_-]+)$/';

    public function __construct(
        private readonly RouteProviderInterface $inner,
        private readonly ContaoFramework $framework,
        private readonly I18nl10nPageRegistry $pageRegistry,
        private readonly I18nl10n $i18nl10n,
        #[AutowireServiceClosure(I18nl10nUrlGenerator::class)]
        private readonly \Closure $urlGenerator,
        private readonly Connection $connection,
        private readonly bool $browserLanguageRedirect = true,
    ) {
    }

    public function getRouteCollectionForRequest(Request $request): RouteCollection
    {
        $collection = $this->inner->getRouteCollectionForRequest($request);
        $routes = $this->getLocalizedRoutes($request);

        if (!$routes) {
            return $collection;
        }

        // Match more specific routes first, so "/en/about/team.html" is not
        // matched as page "/en/about" with the parameters "/team"
        uasort($routes, static function (Route $a, Route $b): int {
            $parametersA = str_contains($a->getPath(), '{!parameters}');
            $parametersB = str_contains($b->getPath(), '{!parameters}');

            if ($parametersA !== $parametersB) {
                return $parametersA ? 1 : -1;
            }

            $pathA = str_replace('{!parameters}', '', $a->getPath());
            $pathB = str_replace('{!parameters}', '', $b->getPath());

            return [substr_count($pathB, '/'), \strlen($pathB)] <=> [substr_count($pathA, '/'), \strlen($pathA)];
        });

        $result = new RouteCollection();

        foreach ($routes as $name => $route) {
            $result->add($name, $route);
        }

        foreach ($collection->all() as $name => $route) {
            if (null === $result->get($name)) {
                $result->add($name, $route);
            }
        }

        return $result;
    }

    public function getRouteByName(string $name): Route
    {
        if (!preg_match(self::ROUTE_PATTERN, $name, $matches)) {
            return $this->inner->getRouteByName($name);
        }

        $this->framework->initialize();

        $page = $this->framework->getAdapter(PageModel::class)->findById((int) $matches[1]);

        if (!$page instanceof PageModel || !$this->pageRegistry->isRoutable($page)) {
            throw new RouteNotFoundException(\sprintf('Page ID "%s" not found', $matches[1]));
        }

        return $this->pageRegistry->localizeRoute($this->pageRegistry->getDefaultRoute($page), $matches[2]);
    }

    public function getRoutesByNames(array|null $names = null): iterable
    {
        return $this->inner->getRoutesByNames($names);
    }

    /**
     * @return array<string, Route>
     */
    private function getLocalizedRoutes(Request $request): array
    {
        $this->framework->initialize();

        $pathInfo = rawurldecode($request->getPathInfo());

        // The request string must start with "/" and must not contain "auto_item" (see contao/contao#4012)
        if (!str_starts_with($pathInfo, '/') || str_contains($pathInfo, '/auto_item/')) {
            return [];
        }

        $roots = $this->findLocalizedRootPages($request->getHost());

        if (!$roots) {
            return [];
        }

        $mode = $this->i18nl10n->getUrlMode();
        $queryLanguage = I18nl10n::URL_MODE_PARAMETER === $mode ? $request->query->get('language') : null;
        $routes = [];

        if ('/' === $pathInfo) {
            if (\is_string($queryLanguage)) {
                foreach ($roots as $root) {
                    if (\in_array($queryLanguage, $this->i18nl10n->getLocalizationsOfRoot($root), true)) {
                        $this->addLanguageRootRoute($root, $queryLanguage, '/', $routes);
                    }
                }
            } elseif ($this->browserLanguageRedirect) {
                $this->addBrowserLanguageRedirect($request, $roots, $routes);
            }

            return $routes;
        }

        foreach ($roots as $root) {
            foreach ($this->i18nl10n->getLocalizationsOfRoot($root) as $language) {
                if (I18nl10n::URL_MODE_PARAMETER === $mode && $language !== $queryLanguage) {
                    continue;
                }

                if (I18nl10n::URL_MODE_URL === $mode) {
                    if ('/'.$language === $pathInfo) {
                        $routes['tl_page.'.$root->id.'.i18nl10n.'.$language.'.redirect'] = new Route(
                            '/'.$language,
                            [
                                '_controller' => RedirectController::class.'::urlRedirectAction',
                                'path' => '/'.$language.'/',
                                'permanent' => true,
                            ],
                        );

                        continue;
                    }

                    if ('/'.$language.'/' === $pathInfo) {
                        $this->addLanguageRootRoute($root, $language, '/'.$language.'/', $routes);

                        continue;
                    }
                }

                $remainder = $this->getAliasPath($pathInfo, $root, $language, $mode);

                if (null === $remainder || '' === $remainder) {
                    continue;
                }

                $this->addPageRoutes($root, $language, $this->getAliasCandidates($remainder), $routes);
            }
        }

        return $routes;
    }

    /**
     * Strip the language, URL prefix and URL suffix from the path.
     */
    private function getAliasPath(string $pathInfo, PageModel $root, string $language, string $mode): string|null
    {
        $path = ltrim($pathInfo, '/');
        $urlSuffix = (string) $root->urlSuffix;

        switch ($mode) {
            case I18nl10n::URL_MODE_URL:
                // The language replaces the URL prefix of the root page
                if (!str_starts_with($path, $language.'/')) {
                    return null;
                }

                $path = substr($path, \strlen($language) + 1);
                break;

            case I18nl10n::URL_MODE_ALIAS:
                $path = $this->stripUrlPrefix($path, $root);

                if (null === $path) {
                    return null;
                }

                // "index.en.html" is generated with the language in the path
                if (preg_match('#^(index|/)\.'.preg_quote($language, '#').'(/.*)?'.preg_quote($urlSuffix, '#').'$#', $path)) {
                    return 'index';
                }

                $urlSuffix = '.'.$language.$urlSuffix;
                break;

            default:
                $path = $this->stripUrlPrefix($path, $root);

                if (null === $path) {
                    return null;
                }
        }

        if ('' !== $urlSuffix) {
            if (!str_ends_with($path, $urlSuffix)) {
                return null;
            }

            $path = substr($path, 0, -\strlen($urlSuffix));
        }

        return $path;
    }

    private function stripUrlPrefix(string $path, PageModel $root): string|null
    {
        $urlPrefix = (string) $root->urlPrefix;

        if ('' === $urlPrefix) {
            return $path;
        }

        if (!str_starts_with($path, $urlPrefix.'/')) {
            return null;
        }

        return substr($path, \strlen($urlPrefix) + 1);
    }

    /**
     * Get the possible aliases of a path ("a/b/c", "a/b", "a").
     *
     * @return list<string>
     */
    private function getAliasCandidates(string $path): array
    {
        $candidates = [];
        $fragments = explode('/', $path);

        for ($i = \count($fragments); $i > 0; --$i) {
            $candidates[] = implode('/', \array_slice($fragments, 0, $i));
        }

        return $candidates;
    }

    /**
     * Add routes for all pages of the root page whose localized or fallback
     * alias matches one of the candidates.
     *
     * @param array<string, Route> $routes
     */
    private function addPageRoutes(PageModel $root, string $language, array $candidates, array &$routes): void
    {
        $matches = [];

        // Published localized aliases first (unpublished ones are never generated)
        $sql = 'SELECT pid, alias FROM tl_page_i18nl10n WHERE language = ? AND alias IN (?)';

        if (!$this->i18nl10n->isPreviewMode()) {
            $sql .= ' AND '.$this->i18nl10n->getPublishedCondition();
        }

        $rows = $this->connection->fetchAllAssociative(
            $sql,
            [$language, $candidates],
            [null, ArrayParameterType::STRING],
        );

        foreach ($rows as $row) {
            $matches[(int) $row['pid']] ??= (string) $row['alias'];
        }

        // Pages without a localization are rendered in the fallback language
        $ids = $this->connection->fetchFirstColumn(
            'SELECT id FROM tl_page WHERE alias IN (?)',
            [$candidates],
            [ArrayParameterType::STRING],
        );

        foreach ($ids as $id) {
            $matches[(int) $id] ??= null;
        }

        $pageAdapter = $this->framework->getAdapter(PageModel::class);

        foreach ($matches as $id => $l10nAlias) {
            $page = $pageAdapter->findById($id);

            if (!$page instanceof PageModel || !$this->pageRegistry->isRoutable($page)) {
                continue;
            }

            try {
                $page->loadDetails();
            } catch (NoRootPageFoundException) {
                continue;
            }

            if ((int) $page->rootId !== (int) $root->id) {
                continue;
            }

            // If $l10nAlias is null, localizeRoute() uses the published
            // localized alias, so a localized page only matches its localized
            // URL, exactly like the URLs that are generated
            $route = $this->pageRegistry->localizeRoute($this->pageRegistry->getDefaultRoute($page), $language, $l10nAlias);
            $routes['tl_page.'.$page->id.'.i18nl10n.'.$language] = $route;
        }
    }

    /**
     * Add a route for the start page of a language ("/en/" or "/?language=en").
     *
     * @param array<string, Route> $routes
     */
    private function addLanguageRootRoute(PageModel $root, string $language, string $path, array &$routes): void
    {
        $pageAdapter = $this->framework->getAdapter(PageModel::class);

        // Prefer an index page, otherwise use the root page (which redirects to the first sub page)
        $target = $pageAdapter->findOneBy(["tl_page.pid = ? AND tl_page.alias IN ('index', '/')"], [$root->id]) ?? $root;
        $target->loadDetails();

        $pageRoute = $this->pageRegistry->localizeRoute($this->pageRegistry->getDefaultRoute($target), $language);

        $routes['tl_page.'.$target->id.'.i18nl10n.'.$language.'.root'] = new Route(
            $path,
            $pageRoute->getDefaults(),
            [],
            $pageRoute->getOptions(),
            $pageRoute->getHost(),
            $pageRoute->getSchemes(),
            $pageRoute->getMethods(),
        );
    }

    /**
     * Redirect "/" to the best localization if the browser does not accept the
     * default language of the root page.
     *
     * @param list<PageModel>      $roots
     * @param array<string, Route> $routes
     */
    private function addBrowserLanguageRedirect(Request $request, array $roots, array &$routes): void
    {
        if (!$request->isMethodSafe()) {
            return;
        }

        $accepted = array_map(
            static fn (string $language): string => strtolower(LocaleUtil::getPrimaryLanguage($language)),
            $request->getLanguages(),
        );

        if (!$accepted) {
            return;
        }

        // Use the root page that Contao would use for this host (domain first, then fallback)
        $root = $roots[0];

        if (\in_array(strtolower(LocaleUtil::getPrimaryLanguage((string) $root->language)), $accepted, true)) {
            return;
        }

        $localizations = $this->i18nl10n->getLocalizationsOfRoot($root);

        foreach ($accepted as $acceptedLanguage) {
            foreach ($localizations as $localization) {
                if (strtolower(LocaleUtil::getPrimaryLanguage($localization)) !== $acceptedLanguage) {
                    continue;
                }

                try {
                    $url = ($this->urlGenerator)()->generate($root, $localization);
                } catch (RoutingExceptionInterface) {
                    return;
                }

                $routes['tl_page.'.$root->id.'.i18nl10n.browser_redirect'] = new Route(
                    '/',
                    [
                        '_controller' => RedirectController::class.'::urlRedirectAction',
                        'path' => $url,
                        'permanent' => false,
                    ],
                    [],
                    [],
                    (string) $root->dns,
                );

                return;
            }
        }
    }

    /**
     * Find the root pages of the host that have localizations, the ones with a
     * matching domain first.
     *
     * @return list<PageModel>
     */
    private function findLocalizedRootPages(string $host): array
    {
        $pageAdapter = $this->framework->getAdapter(PageModel::class);
        $withDomain = [];
        $withoutDomain = [];

        foreach ($this->i18nl10n->getAllRootPages() as $row) {
            if (!$this->i18nl10n->getLocalizationsOfRoot($row)) {
                continue;
            }

            if ($row['dns'] === $host) {
                $withDomain[] = (int) $row['id'];
            } elseif ('' === $row['dns']) {
                $withoutDomain[] = (int) $row['id'];
            }
        }

        $roots = [];

        foreach ([...$withDomain, ...$withoutDomain] as $id) {
            $root = $pageAdapter->findById($id);

            if ($root instanceof PageModel && $root->published) {
                $roots[] = $root->loadDetails();
            }
        }

        return $roots;
    }
}
