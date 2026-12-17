<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\Security\Voter;

use Contao\CoreBundle\Security\DataContainer\CreateAction;
use Contao\CoreBundle\Security\DataContainer\DeleteAction;
use Contao\CoreBundle\Security\DataContainer\ReadAction;
use Contao\CoreBundle\Security\DataContainer\UpdateAction;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * Content elements of articles may only be changed in the languages the user
 * has permissions for.
 */
class ContentLanguageVoter extends AbstractLanguageVoter
{
    protected function getTable(): string
    {
        return 'tl_content';
    }

    protected function hasAccess(TokenInterface $token, CreateAction|DeleteAction|ReadAction|UpdateAction $action): bool
    {
        if ($action instanceof ReadAction) {
            return true;
        }

        if (!$action instanceof CreateAction) {
            $current = $action->getCurrent() ?? [];

            if (!array_key_exists('language', $current) || !array_key_exists('pid', $current) || !array_key_exists('ptable', $current)) {
                $current = $this->connection->fetchAssociative('SELECT pid, ptable, language FROM tl_content WHERE id = ?', [$action->getCurrentId()]) ?: [];
            }

            if (!$this->isAllowed($token, $current)) {
                return false;
            }
        }

        if (!$action instanceof DeleteAction) {
            $new = $action->getNew();

            // Only check the language if it is changed
            if (null !== $new && array_key_exists('language', $new)) {
                $new += $action instanceof UpdateAction ? ($action->getCurrent() ?? []) : [];

                if (!$this->isAllowed($token, $new)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function isAllowed(TokenInterface $token, array $record): bool
    {
        // Only content elements of articles are restricted
        if ('tl_article' !== ($record['ptable'] ?? null) || empty($record['pid'])) {
            return true;
        }

        $pageId = (int) $this->connection->fetchOne('SELECT pid FROM tl_article WHERE id = ?', [$record['pid']]);
        $rootId = $pageId ? $this->getRootIdOfPage($pageId) : 0;

        return !$rootId || $this->hasLanguagePermission($token, $rootId, (string) ($record['language'] ?? ''));
    }
}
