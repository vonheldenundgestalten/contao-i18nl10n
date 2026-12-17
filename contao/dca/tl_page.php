<?php

declare(strict_types=1);

/**
 * i18nl10n Contao Module
 *
 * @copyright   Copyright (c) 2014-2015 Verstärker, Patric Eberle
 * @author      Patric Eberle <line-in@derverstaerker.ch>
 * @package     i18nl10n dca
 * @license     LGPLv3 http://www.gnu.org/licenses/lgpl-3.0.html
 */

/*
 * The callbacks are registered in
 * Verstaerker\I18nl10nBundle\EventListener\DataContainer\PageListener.
 */

$GLOBALS['TL_DCA']['tl_page']['list']['operations']['page_i18nl10n'] = [
    'href' => 'do=i18nl10n',
    'icon' => 'bundles/verstaerkeri18nl10n/img/i18nl10n.png',
    'method' => 'GET',
];

$GLOBALS['TL_DCA']['tl_page']['fields']['i18nl10n_published'] = [
    'default' => true,
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => ['doNotCopy' => true, 'tl_class' => 'w50'],
    'sql' => "char(1) NOT NULL default '1'",
];

$GLOBALS['TL_DCA']['tl_page']['fields']['i18nl10n_localizations'] = [
    'exclude' => true,
    'inputType' => 'rowWizard',
    'fields' => [
        'language' => [
            'label' => &$GLOBALS['TL_LANG']['tl_page']['i18nl10n_language'],
            'inputType' => 'select',
            'eval' => ['includeBlankOption' => true, 'chosen' => true],
        ],
    ],
    'eval' => ['tl_class' => 'clr'],
    'sql' => 'blob NULL',
];
