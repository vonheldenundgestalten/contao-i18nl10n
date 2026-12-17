<?php

declare(strict_types=1);

/**
 * i18nl10n Contao Module
 *
 * The i18nl10n module for Contao allows you to manage multilingual content
 * on the element level rather than with page trees.
 *
 * @copyright   Copyright (c) 2014-2015 Verstärker, Patric Eberle
 * @author      Patric Eberle <line-in@derverstaerker.ch>
 * @package     i18nl10n modules
 * @license     LGPLv3 http://www.gnu.org/licenses/lgpl-3.0.html
 */

namespace Verstaerker\I18nl10nBundle\Module;

use Contao\BackendTemplate;
use Contao\FrontendTemplate;
use Contao\Module;
use Contao\PageModel;
use Contao\StringUtil;
use Contao\System;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingExceptionInterface;
use Verstaerker\I18nl10nBundle\Classes\I18nl10n;
use Verstaerker\I18nl10nBundle\Routing\I18nl10nUrlGenerator;

/**
 * Generates a languages menu.
 * The site visitor is able to switch between available languages.
 *
 * @author Patric Eberle <line-in@derverstaerker.ch>
 *
 * @property string $i18nl10n_langTpl
 * @property string $i18nl10n_langStyle
 * @property bool   $i18nl10n_langHide
 */
class ModuleI18nl10nLanguageSelection extends Module
{
    /**
     * Module wrapper template.
     *
     * @var string
     */
    protected $strTemplate = 'mod_i18nl10n_nav';

    /**
     * Return a wildcard in the back end.
     */
    public function generate(): string
    {
        $request = System::getContainer()->get('request_stack')->getCurrentRequest();

        if ($request && System::getContainer()->get('contao.routing.scope_matcher')->isBackendRequest($request)) {
            $objTemplate = new BackendTemplate('be_wildcard');

            $objTemplate->wildcard = '### '.mb_strtoupper($GLOBALS['TL_LANG']['FMD']['i18nl10nLanguageSelection'][0] ?? 'Language selection').' ###';
            $objTemplate->title = $this->headline;
            $objTemplate->id = $this->id;
            $objTemplate->link = $this->name;
            $objTemplate->href = StringUtil::specialchars(System::getContainer()->get('router')->generate('contao_backend', ['do' => 'themes', 'table' => 'tl_module', 'act' => 'edit', 'id' => $this->id]));

            return $objTemplate->parse();
        }

        $result = parent::generate();

        return empty($this->Template->items) ? '' : $result;
    }

    /**
     * Generate the module.
     */
    protected function compile(): void
    {
        $this->Template->items = '';

        $objPage = $GLOBALS['objPage'] ?? null;

        if (!$objPage instanceof PageModel) {
            return;
        }

        $container = System::getContainer();

        /** @var I18nl10n $i18nl10n */
        $i18nl10n = $container->get('verstaerker_i18nl10n.i18nl10n');

        /** @var I18nl10nUrlGenerator $urlGenerator */
        $urlGenerator = $container->get('verstaerker_i18nl10n.routing.url_generator');

        $languages = $i18nl10n->getLanguagesByRootId((int) $objPage->rootId);

        if (!$languages || !$languages['localizations']) {
            return;
        }

        $preview = $i18nl10n->isPreviewMode();
        $currentLanguage = (string) $objPage->language;

        // Get the untranslated page
        $defaultPage = PageModel::findWithDetails($objPage->id);

        if (null === $defaultPage) {
            return;
        }

        // Collect the available translations
        $translations = [];

        if ($defaultPage->i18nl10n_published || $preview) {
            $translations[$languages['default']] = [
                'title' => $defaultPage->title,
                'pageTitle' => $defaultPage->pageTitle,
                'alias' => $defaultPage->alias,
            ];
        }

        foreach ($languages['localizations'] as $language) {
            if ($row = $i18nl10n->findLocalization((int) $defaultPage->id, $language, !$preview)) {
                $translations[$language] = $row;
            }
        }

        // Only show the language selection if there is more than one language
        if (\count($translations) < 2) {
            return;
        }

        $parameters = $this->getRouteParameters();
        $items = [];

        foreach ($languages['languages'] as $language) {
            if (!isset($translations[$language])) {
                continue;
            }

            $isActive = $language === $currentLanguage;

            // Check if the current language has not to be shown
            if ($isActive && $this->i18nl10n_langHide) {
                continue;
            }

            try {
                $href = $urlGenerator->generate($defaultPage, $language, $parameters);
            } catch (RoutingExceptionInterface) {
                continue;
            }

            $row = $translations[$language];

            $items[] = [
                'id' => $defaultPage->id,
                'alias' => $row['alias'] ?: $defaultPage->alias,
                'title' => StringUtil::specialchars($row['title'] ?: $defaultPage->title),
                'pageTitle' => StringUtil::specialchars($row['pageTitle'] ?: ($row['title'] ?: $defaultPage->pageTitle)),
                'language' => $language,
                'isActive' => $isActive,
                'href' => $href,
                'class' => '',
            ];
        }

        if (!$items) {
            return;
        }

        // Add classes first and last
        $last = \count($items) - 1;
        $items[0]['class'] = trim($items[0]['class'].' first');
        $items[$last]['class'] = trim($items[$last]['class'].' last');

        $objTemplate = new FrontendTemplate($this->i18nl10n_langTpl ?: 'lang_default');

        $objTemplate->type = static::class;
        $objTemplate->items = $items;
        $objTemplate->languages = $i18nl10n->getNativeLanguageNames($languages['languages']);

        // Add stylesheets
        if ('disable' !== $this->i18nl10n_langStyle) {
            $assetsUrl = 'bundles/verstaerkeri18nl10n/';

            $GLOBALS['TL_CSS'][] = $assetsUrl.'css/i18nl10n_lang.css';

            if (\in_array($this->i18nl10n_langStyle, ['text', 'image', 'iso'], true)) {
                $GLOBALS['TL_CSS'][] = $assetsUrl.'css/i18nl10n_lang_'.$this->i18nl10n_langStyle.'.css';
            }
        }

        $this->Template->items = $objTemplate->parse();
    }

    /**
     * Keep the route parameters (e.g. the auto_item of a news reader).
     */
    private function getRouteParameters(): array
    {
        $request = System::getContainer()->get('request_stack')->getMainRequest();

        if (!$request instanceof Request) {
            return [];
        }

        $parameters = $request->attributes->get('parameters');

        return \is_string($parameters) && '' !== $parameters ? ['parameters' => $parameters] : [];
    }
}
