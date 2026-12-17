<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\Security\Voter;

use Contao\BackendUser;
use Contao\CoreBundle\Security\Voter\DataContainer\AbstractDataContainerVoter;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Base class of the i18nl10n language permission voters.
 *
 * Language permissions are stored as "<root page id>::<language>" in the
 * i18nl10n_languages field of users and user groups, "<root id>::*" is the
 * permission for language neutral content.
 */
abstract class AbstractLanguageVoter extends AbstractDataContainerVoter implements ResetInterface
{
    private array $rootIds = [];

    public function __construct(protected readonly Connection $connection)
    {
    }

    public function reset(): void
    {
        $this->rootIds = [];
    }

    protected function hasLanguagePermission(TokenInterface $token, int $rootId, string $language): bool
    {
        $user = $token->getUser();

        if (!$user instanceof BackendUser) {
            return false;
        }

        if ($user->isAdmin) {
            return true;
        }

        return \in_array($rootId.'::'.('' === $language ? '*' : $language), StringUtil::deserialize($user->i18nl10n_languages, true), true);
    }

    protected function getRootIdOfPage(int $pageId): int
    {
        if (isset($this->rootIds[$pageId])) {
            return $this->rootIds[$pageId];
        }

        $id = $pageId;
        $rootId = 0;

        // Walk up the page tree (max. 100 levels)
        for ($i = 0; $id > 0 && $i < 100; ++$i) {
            $page = $this->connection->fetchAssociative('SELECT id, pid, type FROM tl_page WHERE id = ?', [$id]);

            if (false === $page) {
                break;
            }

            if ('root' === $page['type']) {
                $rootId = (int) $page['id'];
                break;
            }

            $id = (int) $page['pid'];
        }

        return $this->rootIds[$pageId] = $rootId;
    }
}
