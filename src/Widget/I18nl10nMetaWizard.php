<?php

declare(strict_types=1);

/*
 * i18nl10n Contao Module
 *
 * @copyright   Copyright (c) 2014-2015 Verstärker, Patric Eberle
 * @author      Patric Eberle <line-in@derverstaerker.ch>
 * @license     MIT
 */

namespace Verstaerker\I18nl10nBundle\Widget;

use Contao\CoreBundle\Util\LocaleUtil;
use Contao\MetaWizard;
use Verstaerker\I18nl10nBundle\Classes\I18nl10n;

/**
 * Meta wizard that also offers the i18nl10n localizations of the root pages.
 */
class I18nl10nMetaWizard extends MetaWizard
{
    public function generate(): string
    {
        $value = \is_array($this->varValue) ? $this->varValue : [];

        foreach (I18nl10n::getInstance()->getAvailableLanguages(false, true) as $language) {
            $language = LocaleUtil::formatAsLocale($language);
            $value[$language] ??= [];
        }

        $this->varValue = $value;

        return parent::generate();
    }
}
