<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle;

use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Configures the Contao i18nl10n bundle.
 *
 * @author Claudio De Facci <http://exploreimpact.de>
 */
class VerstaerkerI18nl10nBundle extends Bundle
{
    /**
     * The bundle resources (config/, contao/, public/) live in the package root.
     */
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }
}
