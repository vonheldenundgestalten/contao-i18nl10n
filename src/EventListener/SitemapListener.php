<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\EventListener;

use Contao\CoreBundle\Event\SitemapEvent;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\PageModel;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\Matcher\RequestMatcherInterface;
use Verstaerker\I18nl10nBundle\Classes\I18nl10n;
use Verstaerker\I18nl10nBundle\Routing\I18nl10nUrlGenerator;
use Verstaerker\I18nl10nBundle\Routing\LanguageContext;

/**
 * Adds the localized URLs to the sitemap (replaces the getSearchablePages hook).
 *
 * Every URL of the sitemap (pages, news, events, …) is matched to its page and
 * route parameters, and the URLs of all published localizations are added.
 * This also makes the crawler index the localized pages.
 */
#[AsEventListener(priority: -128)]
class SitemapListener
{
    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly RequestMatcherInterface $router,
        private readonly I18nl10n $i18nl10n,
        private readonly I18nl10nUrlGenerator $urlGenerator,
    ) {
    }

    public function __invoke(SitemapEvent $event): void
    {
        $this->framework->initialize();

        $document = $event->getDocument();
        $rootPageIds = array_map('intval', $event->getRootPageIds());
        $existing = [];

        foreach ($document->getElementsByTagName('loc') as $loc) {
            $existing[trim($loc->textContent)] = true;
        }

        $unpublished = [];

        foreach (array_keys($existing) as $url) {
            foreach ($this->getLocalizedUrls((string) $url, $rootPageIds, $unpublished) as $localizedUrl) {
                if (isset($existing[$localizedUrl])) {
                    continue;
                }

                $existing[$localizedUrl] = true;
                $event->addUrlToDefaultUrlSet($localizedUrl);
            }
        }

        // Remove the pages whose default language is not published
        foreach (iterator_to_array($document->getElementsByTagName('loc')) as $loc) {
            if (isset($unpublished[trim($loc->textContent)])) {
                $loc->parentNode?->parentNode?->removeChild($loc->parentNode);
            }
        }
    }

    /**
     * @return list<string>
     */
    private function getLocalizedUrls(string $url, array $rootPageIds, array &$unpublished): array
    {
        $request = Request::create($url);

        // Request::create() adds a default Accept-Language header, which would
        // trigger the browser language redirect of "/"
        $request->headers->remove('Accept-Language');

        try {
            $attributes = $this->router->matchRequest($request);
        } catch (RoutingExceptionInterface) {
            return [];
        }

        $page = $attributes['pageModel'] ?? null;

        // Skip URLs that are no pages or that are localized already
        if (!$page instanceof PageModel || isset($attributes[LanguageContext::ATTRIBUTE])) {
            return [];
        }

        $page->loadDetails();

        if (!\in_array((int) $page->rootId, $rootPageIds, true)) {
            return [];
        }

        $languages = $this->i18nl10n->getLanguagesByRootId((int) $page->rootId);

        if (!$languages) {
            return [];
        }

        if (!$page->i18nl10n_published && !str_starts_with((string) $page->type, 'error_')) {
            $unpublished[$url] = true;
        }

        $parameters = [];

        if (\is_string($attributes['parameters'] ?? null) && '' !== $attributes['parameters']) {
            $parameters['parameters'] = $attributes['parameters'];
        }

        $urls = [];

        foreach ($languages['localizations'] ?? [] as $language) {
            // Only add pages with a published localization
            if (null === $this->i18nl10n->findLocalization((int) $page->id, $language)) {
                continue;
            }

            try {
                $urls[] = $this->urlGenerator->generate($page, $language, $parameters, UrlGeneratorInterface::ABSOLUTE_URL);
            } catch (RoutingExceptionInterface) {
                // ignore
            }
        }

        return $urls;
    }
}
