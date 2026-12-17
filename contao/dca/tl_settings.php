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
    ->addLegend('i18nl10n_legend', 'chmod_legend', PaletteManipulator::POSITION_BEFORE)
    ->addField('i18nl10n_urlParam', 'i18nl10n_legend', PaletteManipulator::POSITION_APPEND)
    ->applyToPalette('default', 'tl_settings')
;

$GLOBALS['TL_DCA']['tl_settings']['fields']['i18nl10n_urlParam'] = [
    'inputType' => 'radio',
    'options' => ['parameter', 'alias', 'url'],
    'reference' => &$GLOBALS['TL_LANG']['tl_settings']['i18nl10n_urlParamLabels'],
    'eval' => ['mandatory' => true, 'tl_class' => 'w50'],
];
