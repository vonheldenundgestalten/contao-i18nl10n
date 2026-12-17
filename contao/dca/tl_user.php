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

use Contao\CoreBundle\DataContainer\PaletteManipulator;

PaletteManipulator::create()
    ->addLegend('i18nl10n_legend', 'pagemounts_legend', PaletteManipulator::POSITION_BEFORE)
    ->addField('i18nl10n_languages', 'i18nl10n_legend', PaletteManipulator::POSITION_APPEND)
    ->applyToPalette('extend', 'tl_user')
    ->applyToPalette('custom', 'tl_user')
;

$GLOBALS['TL_DCA']['tl_user']['fields']['i18nl10n_languages'] = [
    'exclude' => true,
    'inputType' => 'checkbox',
    'options_callback' => static fn (): array => Verstaerker\I18nl10nBundle\Classes\I18nl10n::getInstance()->getLanguageOptionsForUserOrGroup(),
    'eval' => ['multiple' => true],
    'sql' => 'blob NULL',
];
