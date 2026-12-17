<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\Security\Voter;

use Contao\CoreBundle\Security\DataContainer\CreateAction;
use Contao\CoreBundle\Security\DataContainer\DeleteAction;
use Contao\CoreBundle\Security\DataContainer\ReadAction;
use Contao\CoreBundle\Security\DataContainer\UpdateAction;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * Pages (the default language) may only be changed with the permission for
 * the language of their root page.
 */
class PageLanguageVoter extends AbstractLanguageVoter
{
    protected function getTable(): string
    {
        return 'tl_page';
    }

    protected function hasAccess(TokenInterface $token, CreateAction|DeleteAction|ReadAction|UpdateAction $action): bool
    {
        if ($action instanceof ReadAction || $action instanceof CreateAction) {
            return true;
        }

        $id = (int) $action->getCurrentId();
        $rootId = $id ? $this->getRootIdOfPage($id) : 0;

        if (!$rootId) {
            return true;
        }

        $root = $this->connection->fetchAssociative('SELECT language, i18nl10n_localizations FROM tl_page WHERE id = ?', [$rootId]);

        // Only restrict root pages that are managed by i18nl10n
        if (false === $root || empty($root['i18nl10n_localizations'])) {
            return true;
        }

        return $this->hasLanguagePermission($token, $rootId, (string) $root['language']);
    }
}
