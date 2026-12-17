<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\CoreBundle\Routing\ScopeMatcher;
use Contao\Model;
use Contao\PageModel;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Only show elements that belong to the current or to all languages.
 */
#[AsHook('isVisibleElement')]
class IsVisibleElementListener
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly ScopeMatcher $scopeMatcher,
    ) {
    }

    public function __invoke(Model $element, bool $isVisible): bool
    {
        $request = $this->requestStack->getCurrentRequest();

        // Show all elements in the back end
        if (!$request || !$this->scopeMatcher->isFrontendRequest($request)) {
            return $isVisible;
        }

        if (!$isVisible || empty($element->language)) {
            return $isVisible;
        }

        $page = $GLOBALS['objPage'] ?? null;

        // Check if the given language is valid or the fallback should be used
        $language = $page instanceof PageModel && $page->useFallbackLanguage
            ? $page->rootLanguage
            : ($page instanceof PageModel ? $page->language : ($GLOBALS['TL_LANGUAGE'] ?? null));

        return $element->language === $language;
    }
}
