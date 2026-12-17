<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\Routing;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Knows the language that page URLs should currently be generated in.
 *
 * The language is either forced explicitly (e.g. by the language switcher)
 * or taken from the "_i18nl10n_language" request attribute, which is set by
 * the localized routes and the LocalizePageListener. Outside of a localized
 * front end request (e.g. in the back end) no language is set, so the
 * default URLs are generated.
 */
class LanguageContext implements ResetInterface
{
    public const ATTRIBUTE = '_i18nl10n_language';

    /**
     * @var list<string>
     */
    private array $forced = [];

    public function __construct(private readonly RequestStack $requestStack)
    {
    }

    public function getCurrentLanguage(): string|null
    {
        if ($this->forced) {
            return $this->forced[array_key_last($this->forced)];
        }

        foreach ([$this->requestStack->getCurrentRequest(), $this->requestStack->getMainRequest()] as $request) {
            $language = $request?->attributes->get(self::ATTRIBUTE);

            if (\is_string($language) && '' !== $language) {
                return $language;
            }
        }

        return null;
    }

    /**
     * Run the callable with the given language forced.
     *
     * @template T
     *
     * @param callable(): T $callable
     *
     * @return T
     */
    public function runWithLanguage(string $language, callable $callable): mixed
    {
        $this->forced[] = $language;

        try {
            return $callable();
        } finally {
            array_pop($this->forced);
        }
    }

    public function reset(): void
    {
        $this->forced = [];
    }
}
