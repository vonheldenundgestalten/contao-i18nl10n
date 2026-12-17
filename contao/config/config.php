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
 * @package     i18nl10n config
 * @license     LGPLv3 http://www.gnu.org/licenses/lgpl-3.0.html
 */

use Contao\ArrayUtil;
use Verstaerker\I18nl10nBundle\Backend\LocalizeAllController;
use Verstaerker\I18nl10nBundle\Module\ModuleI18nl10nLanguageSelection;
use Verstaerker\I18nl10nBundle\Widget\I18nl10nMetaWizard;

/*
 * Back end modules (after "Site structure")
 */
ArrayUtil::arrayInsert(
    $GLOBALS['BE_MOD']['design'],
    array_search('page', array_keys($GLOBALS['BE_MOD']['design']), true) + 1,
    [
        'i18nl10n' => [
            'tables' => ['tl_page_i18nl10n'],
            'localize_all' => [LocalizeAllController::class, 'run'],
        ],
    ],
);

/*
 * Front end modules
 */
$GLOBALS['FE_MOD']['i18nl10n']['i18nl10nLanguageSelection'] = ModuleI18nl10nLanguageSelection::class;

/*
 * Back end form fields
 */
$GLOBALS['BE_FFL']['i18nl10nMetaWizard'] = I18nl10nMetaWizard::class;

/*
 * Inherit language permissions
 */
$GLOBALS['TL_PERMISSIONS'][] = 'i18nl10n_languages';
