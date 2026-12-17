<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\EventListener;

use Contao\CoreBundle\Exception\PageNotFoundException;
use Contao\CoreBundle\Routing\ScopeMatcher;
use Contao\CoreBundle\Util\LocaleUtil;
use Contao\PageModel;
use Contao\StringUtil;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Verstaerker\I18nl10nBundle\Classes\I18nl10n;
use Verstaerker\I18nl10nBundle\Routing\I18nl10nUrlGenerator;
use Verstaerker\I18nl10nBundle\Routing\LanguageContext;

/**
 * Localizes the page of a front end request.
 *
 * Replaces the PageI18nl10nRegular page type of Contao 4: runs after the
 * routing (priority 32) and before the locale listener (priority 16).
 */
class LocalizePageListener
{
    public function __construct(
        private readonly ScopeMatcher $scopeMatcher,
        private readonly I18nl10n $i18nl10n,
        private readonly I18nl10nUrlGenerator $urlGenerator,
        private readonly bool $browserLanguageRedirect = true,
    ) {
    }

    #[AsEventListener(priority: 20)]
    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();

        if (!$this->scopeMatcher->isFrontendRequest($request)) {
            return;
        }

        $page = $request->attributes->get('pageModel');

        if (!$page instanceof PageModel) {
            return;
        }

        $page->loadDetails();

        $languages = $this->i18nl10n->getLanguagesByRootId((int) $page->rootId);

        if (!$languages) {
            return;
        }

        $language = $this->getRequestLanguage($request, $page, $languages);
        $isErrorPage = str_starts_with((string) $page->type, 'error_');

        // Default language
        if (null === $language || $language === $languages['default']) {
            $request->attributes->set(LanguageContext::ATTRIBUTE, $languages['default']);

            // If the default language is not published, give error 404
            if (!$isErrorPage && !$page->i18nl10n_published && !$this->i18nl10n->isPreviewMode()) {
                throw new PageNotFoundException('Page not found: '.$request->getUri());
            }

            $this->addAlternateLinks($request, $page, $languages);

            return;
        }

        $request->attributes->set(LanguageContext::ATTRIBUTE, $language);
        $request->attributes->set('_locale', LocaleUtil::formatAsLocale($language));

        // Work on a detached copy, so the localized values are never saved and
        // do not leak into other models of the same page
        $localized = $page->cloneDetached();

        if (null === $this->i18nl10n->findPublishedL10nPage($localized, $language)) {
            if ($isErrorPage) {
                return;
            }

            // Neither the fallback nor the localization is published
            throw new PageNotFoundException('Page not found: '.$request->getUri());
        }

        $request->attributes->set('pageModel', $localized);

        if (!$isErrorPage) {
            $this->addAlternateLinks($request, $localized, $languages);
        }
    }

    /**
     * Make sure shared caches do not serve the browser language redirect of
     * "/" to everyone.
     */
    #[AsEventListener]
    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$this->browserLanguageRedirect || !$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        if ('/' !== $request->getPathInfo() || $request->query->has('language') || !$this->scopeMatcher->isFrontendRequest($request)) {
            return;
        }

        $event->getResponse()->setVary('Accept-Language', false);
    }

    private function getRequestLanguage(Request $request, PageModel $page, array $languages): string|null
    {
        $language = $request->attributes->get(LanguageContext::ATTRIBUTE);

        if (\is_string($language) && \in_array($language, $languages['languages'], true)) {
            return $language;
        }

        $mode = $this->i18nl10n->getUrlMode();

        if (I18nl10n::URL_MODE_PARAMETER === $mode) {
            $language = $request->query->get('language');

            return \is_string($language) && \in_array($language, $languages['localizations'], true) ? $language : null;
        }

        // Error pages are matched by the Contao 404 route; guess the language from the URL
        if (str_starts_with((string) $page->type, 'error_')) {
            $path = $request->getPathInfo();

            foreach ($languages['localizations'] as $localization) {
                if (
                    (I18nl10n::URL_MODE_URL === $mode && str_starts_with($path, '/'.$localization.'/'))
                    || (I18nl10n::URL_MODE_ALIAS === $mode && str_contains($path, '.'.$localization.'.'))
                ) {
                    return $localization;
                }
            }
        }

        return null;
    }

    /**
     * Add hreflang links for all published languages of the page.
     */
    private function addAlternateLinks(Request $request, PageModel $page, array $languages): void
    {
        // Pages shown in the fallback language duplicate the default language
        if (!$languages['localizations'] || $page->useFallbackLanguage) {
            return;
        }

        $parameters = [];

        if (\is_string($request->attributes->get('parameters')) && '' !== $request->attributes->get('parameters')) {
            $parameters['parameters'] = $request->attributes->get('parameters');
        }

        $current = $request->attributes->get(LanguageContext::ATTRIBUTE);
        $links = [];

        $alternatives = [
            ['language' => $current, 'title' => $page->title],
            ...$this->i18nl10n->getLanguageAlternativesByPage($page),
        ];

        foreach ($alternatives as $alternative) {
            $language = (string) $alternative['language'];

            try {
                $url = $this->urlGenerator->generate($page, $language, $parameters, UrlGeneratorInterface::ABSOLUTE_URL);
            } catch (RoutingExceptionInterface) {
                continue;
            }

            $links[$language] = \sprintf(
                '<link rel="alternate" hreflang="%s" href="%s">',
                StringUtil::specialchars(LocaleUtil::formatAsLanguageTag($language)),
                StringUtil::specialchars($url),
            );
        }

        if (\count($links) < 2) {
            return;
        }

        $GLOBALS['TL_HEAD'] = [...($GLOBALS['TL_HEAD'] ?? []), ...array_values($links)];
    }
}
