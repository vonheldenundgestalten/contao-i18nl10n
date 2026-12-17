<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\Routing;

use Contao\CoreBundle\Routing\Page\PageRoute;
use Contao\PageModel;
use Symfony\Cmf\Component\Routing\RouteObjectInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RequestContext;
use Verstaerker\I18nl10nBundle\Classes\I18nl10n;

/**
 * Decorates the Contao page URL generator.
 *
 * In the "parameter" URL mode the language cannot be part of the route path,
 * so it is added as "language" query parameter to localized page routes.
 */
class I18nl10nPageUrlGenerator implements UrlGeneratorInterface
{
    public function __construct(
        private readonly UrlGeneratorInterface $inner,
        private readonly I18nl10nPageRegistry $pageRegistry,
        private readonly I18nl10n $i18nl10n,
    ) {
    }

    public function generate(string $name, array $parameters = [], int $referenceType = self::ABSOLUTE_PATH): string
    {
        if (I18nl10n::URL_MODE_PARAMETER === $this->i18nl10n->getUrlMode() && PageRoute::PAGE_BASED_ROUTE_NAME === $name) {
            // Resolve the route here, so the localized route defaults can be checked
            if (($parameters[RouteObjectInterface::CONTENT_OBJECT] ?? null) instanceof PageModel) {
                $parameters[RouteObjectInterface::ROUTE_OBJECT] = $this->pageRegistry->getRoute($parameters[RouteObjectInterface::CONTENT_OBJECT]);
                unset($parameters[RouteObjectInterface::CONTENT_OBJECT]);
            }

            $route = $parameters[RouteObjectInterface::ROUTE_OBJECT] ?? null;

            if ($route instanceof PageRoute && !isset($parameters['language']) && ($language = $route->getDefault(LanguageContext::ATTRIBUTE))) {
                $parameters['language'] = $language;
            }
        }

        return $this->inner->generate($name, $parameters, $referenceType);
    }

    public function setContext(RequestContext $context): void
    {
        $this->inner->setContext($context);
    }

    public function getContext(): RequestContext
    {
        return $this->inner->getContext();
    }
}
