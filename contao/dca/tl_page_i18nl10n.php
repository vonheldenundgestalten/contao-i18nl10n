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
 * @package     i18nl10n dca
 * @license     LGPLv3 http://www.gnu.org/licenses/lgpl-3.0.html
 */

use Contao\Controller;
use Contao\DataContainer;
use Contao\DC_Table;
use Contao\System;

/*
 * The callbacks are registered in
 * Verstaerker\I18nl10nBundle\EventListener\DataContainer\PageI18nl10nListener.
 */

System::loadLanguageFile('tl_page');
Controller::loadDataContainer('tl_page');

$pageFields = $GLOBALS['TL_DCA']['tl_page']['fields'];

$GLOBALS['TL_DCA']['tl_page_i18nl10n'] = [
    // Config
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_page',
        'enableVersioning' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'pid' => 'index',
                'alias' => 'index',
                'pid,language' => 'index',
            ],
        ],
    ],

    // List
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_TREE_EXTENDED,
            'panelLayout' => 'filter;search',
            'defaultSearchField' => 'title',
        ],
        'label' => [
            'fields' => ['title', 'language'],
            'format' => '%s [%s]',
        ],
        'global_operations' => [
            'localize_all' => [
                'href' => 'key=localize_all',
                'class' => 'header_l10n_localize_all',
                'icon' => 'bundles/verstaerkeri18nl10n/img/localize_all.png',
            ],
            'all',
        ],
    ],

    // Palettes (adjusted to the type of the parent page by the onload_callback)
    'palettes' => [
        'default' => '{i18nl10n_menuLegend},title,alias;'
            .'{i18nl10n_metaLegend},pageTitle,description;'
            .'{i18nl10n_expertLegend:hide},cssClass;'
            .'{publish_legend},start,stop;'
            .'{i18nl10n_legend},language,i18nl10n_published',
    ],

    // Fields
    'fields' => [
        'id' => [
            'sql' => 'int(10) unsigned NOT NULL auto_increment',
        ],
        'pid' => [
            'foreignKey' => 'tl_page.title',
            'sql' => "int(10) unsigned NOT NULL default '0'",
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
        ],
        'sorting' => [
            'sql' => "int(10) unsigned NOT NULL default '0'",
        ],
        'tstamp' => [
            'sql' => "int(10) unsigned NOT NULL default '0'",
        ],
        'language' => [
            'label' => &$GLOBALS['TL_LANG']['MSC']['i18nl10n_fields']['language']['label'],
            'exclude' => true,
            'filter' => true,
            'search' => true,
            'inputType' => 'select',
            'eval' => [
                'mandatory' => true,
                'maxlength' => 5,
                'nospace' => true,
                'doNotCopy' => true,
                'includeBlankOption' => true,
                'tl_class' => 'w50 clr',
            ],
            'sql' => "varchar(5) NOT NULL default ''",
        ],
        'title' => [
            'label' => &$GLOBALS['TL_LANG']['tl_page']['title'],
            'exclude' => true,
            'search' => true,
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'maxlength' => 255, 'decodeEntities' => true, 'basicEntities' => true, 'tl_class' => 'w50'],
            'sql' => $pageFields['title']['sql'] ?? "varchar(255) NOT NULL default ''",
        ],
        'alias' => [
            'label' => &$GLOBALS['TL_LANG']['tl_page']['alias'],
            'exclude' => true,
            'search' => true,
            'inputType' => 'text',
            'eval' => ['rgxp' => 'folderalias', 'doNotCopy' => true, 'maxlength' => 255, 'tl_class' => 'w50'],
            'sql' => $pageFields['alias']['sql'] ?? "varbinary(255) NOT NULL default ''",
        ],
        'pageTitle' => [
            'label' => &$GLOBALS['TL_LANG']['tl_page']['pageTitle'],
            'exclude' => true,
            'search' => true,
            'inputType' => 'text',
            'eval' => ['maxlength' => 255, 'decodeEntities' => true, 'basicEntities' => true, 'tl_class' => 'w50'],
            'sql' => $pageFields['pageTitle']['sql'] ?? "varchar(255) NOT NULL default ''",
        ],
        'description' => [
            'label' => &$GLOBALS['TL_LANG']['tl_page']['description'],
            'exclude' => true,
            'search' => true,
            'inputType' => 'textarea',
            'eval' => ['style' => 'height:60px', 'decodeEntities' => true, 'basicEntities' => true, 'tl_class' => 'clr'],
            'sql' => $pageFields['description']['sql'] ?? 'text NULL',
        ],
        'url' => [
            'label' => &$GLOBALS['TL_LANG']['tl_page']['url'],
            'exclude' => true,
            'search' => true,
            'inputType' => 'text',
            'eval' => ['rgxp' => 'url', 'decodeEntities' => true, 'maxlength' => 2048, 'dcaPicker' => true, 'tl_class' => 'w50'],
            'sql' => $pageFields['url']['sql'] ?? "varchar(2048) NOT NULL default ''",
        ],
        'cssClass' => [
            'label' => &$GLOBALS['TL_LANG']['tl_page']['cssClass'],
            'exclude' => true,
            'inputType' => 'text',
            'eval' => ['maxlength' => 64, 'tl_class' => 'w50'],
            'sql' => $pageFields['cssClass']['sql'] ?? "varchar(64) NOT NULL default ''",
        ],
        'dateFormat' => [
            'label' => &$GLOBALS['TL_LANG']['tl_page']['dateFormat'],
            'exclude' => true,
            'inputType' => 'text',
            'eval' => ['helpwizard' => true, 'decodeEntities' => true, 'tl_class' => 'w50'],
            'explanation' => 'dateFormat',
            'sql' => $pageFields['dateFormat']['sql'] ?? "varchar(32) NOT NULL default ''",
        ],
        'timeFormat' => [
            'label' => &$GLOBALS['TL_LANG']['tl_page']['timeFormat'],
            'exclude' => true,
            'inputType' => 'text',
            'eval' => ['decodeEntities' => true, 'tl_class' => 'w50'],
            'sql' => $pageFields['timeFormat']['sql'] ?? "varchar(32) NOT NULL default ''",
        ],
        'datimFormat' => [
            'label' => &$GLOBALS['TL_LANG']['tl_page']['datimFormat'],
            'exclude' => true,
            'inputType' => 'text',
            'eval' => ['decodeEntities' => true, 'tl_class' => 'w50'],
            'sql' => $pageFields['datimFormat']['sql'] ?? "varchar(32) NOT NULL default ''",
        ],
        'start' => [
            'label' => &$GLOBALS['TL_LANG']['tl_page']['start'],
            'exclude' => true,
            'inputType' => 'text',
            'eval' => ['rgxp' => 'datim', 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'sql' => $pageFields['start']['sql'] ?? "varchar(10) NOT NULL default ''",
        ],
        'stop' => [
            'label' => &$GLOBALS['TL_LANG']['tl_page']['stop'],
            'exclude' => true,
            'inputType' => 'text',
            'eval' => ['rgxp' => 'datim', 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'sql' => $pageFields['stop']['sql'] ?? "varchar(10) NOT NULL default ''",
        ],
        'i18nl10n_published' => [
            'label' => &$GLOBALS['TL_LANG']['tl_page']['i18nl10n_published'],
            'exclude' => true,
            'toggle' => true,
            'filter' => true,
            'inputType' => 'checkbox',
            'eval' => ['doNotCopy' => true, 'tl_class' => 'w50 m12'],
            'sql' => "char(1) NOT NULL default '1'",
        ],
    ],
];

unset($pageFields);
