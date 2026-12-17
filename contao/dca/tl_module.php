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

use Contao\Controller;

$GLOBALS['TL_DCA']['tl_module']['palettes']['i18nl10nLanguageSelection'] = '
    {title_legend},name,headline,type;
    {template_legend},i18nl10n_langTpl,i18nl10n_langStyle,i18nl10n_langHide;
    {protected_legend:hide},protected;
    {expert_legend:hide},guests,cssID
';

$GLOBALS['TL_DCA']['tl_module']['fields']['i18nl10n_langTpl'] = [
    'exclude' => true,
    'inputType' => 'select',
    'options_callback' => static fn () => Controller::getTemplateGroup('lang_'),
    'eval' => ['tl_class' => 'w50'],
    'sql' => "varchar(64) NOT NULL default 'lang_default'",
];

$GLOBALS['TL_DCA']['tl_module']['fields']['i18nl10n_langStyle'] = [
    'exclude' => true,
    'inputType' => 'radio',
    'default' => 'full',
    'options' => ['full', 'text', 'image', 'iso', 'disable'],
    'reference' => &$GLOBALS['TL_LANG']['tl_module']['i18nl10n_langStyleLabels'],
    'eval' => ['tl_class' => 'w50'],
    'sql' => "varchar(64) NOT NULL default 'full'",
];

$GLOBALS['TL_DCA']['tl_module']['fields']['i18nl10n_langHide'] = [
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'clr'],
    'sql' => "char(1) NOT NULL default ''",
];
