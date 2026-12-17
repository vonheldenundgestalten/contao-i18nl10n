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
 * The language is added to all palettes and the language flags are added to
 * the labels in Verstaerker\I18nl10nBundle\EventListener\DataContainer\ContentListener.
 */

$GLOBALS['TL_DCA']['tl_content']['fields']['language'] = [
    'label' => &$GLOBALS['TL_LANG']['MSC']['i18nl10n_fields']['language']['label'],
    'exclude' => true,
    'filter' => true,
    'inputType' => 'select',
    'eval' => ['includeBlankOption' => true, 'maxlength' => 5, 'nospace' => true, 'tl_class' => 'w50'],
    'sql' => "varchar(5) NOT NULL default ''",
];
