<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\ContaoManager;

use Contao\CalendarBundle\ContaoCalendarBundle;
use Contao\CoreBundle\ContaoCoreBundle;
use Contao\ManagerPlugin\Bundle\BundlePluginInterface;
use Contao\ManagerPlugin\Bundle\Config\BundleConfig;
use Contao\ManagerPlugin\Bundle\Parser\ParserInterface;
use Contao\NewsBundle\ContaoNewsBundle;
use Verstaerker\I18nl10nBundle\VerstaerkerI18nl10nBundle;

/**
 * Plugin for the Contao Manager.
 *
 * @author Claudio De Facci <http://exploreimpact.de>
 */
class Plugin implements BundlePluginInterface
{
    public function getBundles(ParserInterface $parser): array
    {
        return [
            BundleConfig::create(VerstaerkerI18nl10nBundle::class)
                ->setLoadAfter([
                    ContaoCoreBundle::class,
                    ContaoNewsBundle::class,
                    ContaoCalendarBundle::class,
                ])
                ->setReplace(['i18nl10n']),
        ];
    }
}
