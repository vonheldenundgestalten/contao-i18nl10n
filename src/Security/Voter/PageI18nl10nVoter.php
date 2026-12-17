<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\Security\Voter;

use Contao\CoreBundle\Security\ContaoCorePermissions;
use Contao\CoreBundle\Security\DataContainer\CreateAction;
use Contao\CoreBundle\Security\DataContainer\DeleteAction;
use Contao\CoreBundle\Security\DataContainer\ReadAction;
use Contao\CoreBundle\Security\DataContainer\UpdateAction;
use Doctrine\DBAL\Connection;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;

/**
 * Localizations may only be changed if the user may edit the page, its page
 * type and the language.
 */
class PageI18nl10nVoter extends AbstractLanguageVoter
{
    public function __construct(
        Connection $connection,
        private readonly AccessDecisionManagerInterface $accessDecisionManager,
    ) {
        parent::__construct($connection);
    }

    protected function getTable(): string
    {
        return 'tl_page_i18nl10n';
    }

    protected function hasAccess(TokenInterface $token, CreateAction|DeleteAction|ReadAction|UpdateAction $action): bool
    {
        if ($action instanceof ReadAction) {
            return true;
        }

        if (!$action instanceof CreateAction) {
            $current = $action->getCurrent() ?? [];

            if (!array_key_exists('language', $current) || !array_key_exists('pid', $current)) {
                $current = $this->connection->fetchAssociative('SELECT pid, language FROM tl_page_i18nl10n WHERE id = ?', [$action->getCurrentId()]) ?: [];
            }

            if (!$this->isAllowed($token, $current)) {
                return false;
            }
        }

        if (!$action instanceof DeleteAction && null !== ($new = $action->getNew())) {
            $new += $action instanceof UpdateAction ? ($action->getCurrent() ?? []) : [];

            if (!empty($new['pid']) && !$this->isAllowed($token, $new, '' === (string) ($new['language'] ?? ''))) {
                return false;
            }
        }

        return true;
    }

    private function isAllowed(TokenInterface $token, array $record, bool $ignoreLanguage = false): bool
    {
        $pageId = (int) ($record['pid'] ?? 0);

        if (!$pageId) {
            return true;
        }

        if (
            !$this->accessDecisionManager->decide($token, [ContaoCorePermissions::USER_CAN_ACCESS_PAGE], $pageId)
            || !$this->accessDecisionManager->decide($token, [ContaoCorePermissions::USER_CAN_EDIT_PAGE], $pageId)
        ) {
            return false;
        }

        $type = $this->connection->fetchOne('SELECT type FROM tl_page WHERE id = ?', [$pageId]);

        if (false !== $type && !$this->accessDecisionManager->decide($token, [ContaoCorePermissions::USER_CAN_ACCESS_PAGE_TYPE], $type)) {
            return false;
        }

        if ($ignoreLanguage) {
            return true;
        }

        $rootId = $this->getRootIdOfPage($pageId);

        return !$rootId || $this->hasLanguagePermission($token, $rootId, (string) ($record['language'] ?? ''));
    }
}
