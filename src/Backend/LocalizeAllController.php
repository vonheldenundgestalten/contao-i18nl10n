<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\Backend;

use Contao\CoreBundle\Csrf\ContaoCsrfTokenManager;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Contao\DataContainer;
use Contao\Message;
use Contao\StringUtil;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Verstaerker\I18nl10nBundle\Classes\I18nl10n;

/**
 * Back end action "key=localize_all": creates the missing localizations of
 * all pages the current user may edit.
 */
class LocalizeAllController
{
    private const FORM_ID = 'i18nl10n_localize_all';

    public function __construct(
        private readonly I18nl10n $i18nl10n,
        private readonly Connection $connection,
        private readonly Security $security,
        private readonly RequestStack $requestStack,
        private readonly UrlGeneratorInterface $router,
        private readonly ContaoCsrfTokenManager $csrfTokenManager,
    ) {
    }

    public function run(DataContainer|null $dc = null): RedirectResponse|string
    {
        $request = $this->requestStack->getCurrentRequest();
        $backUrl = $this->router->generate('contao_backend', ['do' => $request?->query->get('do', 'i18nl10n') ?? 'i18nl10n']);

        if ($request && $request->isMethod('POST') && self::FORM_ID === $request->request->get('FORM_SUBMIT')) {
            $count = $this->localizeAll();

            Message::addConfirmation(\sprintf($GLOBALS['TL_LANG']['tl_page_i18nl10n']['msg_localized'] ?? '%s localizations created.', $count));

            return new RedirectResponse($backUrl, 303);
        }

        return $this->renderForm($backUrl);
    }

    private function renderForm(string $backUrl): string
    {
        $lang = $GLOBALS['TL_LANG']['tl_page_i18nl10n'] ?? [];
        $domains = '';

        foreach ($this->i18nl10n->getAvailableLanguages(true) as $domain => $config) {
            $localizations = '';

            foreach ($config['localizations'] as $localization) {
                $localizations .= \sprintf('<li>%s [%s]</li>', StringUtil::specialchars($this->i18nl10n->getLanguageName($localization)), $localization);
            }

            if ('' === $localizations) {
                $localizations = \sprintf('<li>%s</li>', $lang['no_languages'] ?? '-');
            }

            $domains .= \sprintf(
                '<li class="i18nl10n_localize_domain">%s (%s [%s])<ul>%s</ul></li>',
                StringUtil::specialchars((string) $domain),
                StringUtil::specialchars($this->i18nl10n->getLanguageName($config['default'])),
                $config['default'],
                $localizations,
            );
        }

        return \sprintf(
            '<div id="tl_buttons"><a href="%1$s" class="header_back" title="%2$s">%2$s</a></div>
            <form class="tl_form i18nl10n_localize" method="post">
                <div class="tl_formbody_edit">
                    <input type="hidden" name="FORM_SUBMIT" value="%3$s">
                    <input type="hidden" name="REQUEST_TOKEN" value="%4$s">
                    <div class="tl_tbox">
                        <p class="tl_info">%5$s</p>
                        <ul class="i18nl10n_localize_list">%6$s</ul>
                    </div>
                </div>
                <div class="tl_formbody_submit">
                    <div class="tl_submit_container">
                        <button type="submit" class="tl_submit">%7$s</button>
                        <a href="%1$s" class="tl_submit">%8$s</a>
                    </div>
                </div>
            </form>',
            StringUtil::specialchars($backUrl),
            StringUtil::specialchars($GLOBALS['TL_LANG']['MSC']['backBT'] ?? 'Back'),
            self::FORM_ID,
            StringUtil::specialchars($this->csrfTokenManager->getDefaultTokenValue()),
            $lang['msg_localize_all'] ?? '',
            $domains,
            StringUtil::specialchars(mb_ucfirst($GLOBALS['TL_LANG']['MSC']['yes'] ?? 'yes')),
            StringUtil::specialchars(mb_ucfirst($GLOBALS['TL_LANG']['MSC']['no'] ?? 'no')),
        );
    }

    /**
     * Create the missing localizations of all pages the user may edit.
     */
    private function localizeAll(): int
    {
        $count = 0;
        $time = time();

        foreach ($this->i18nl10n->getAvailableLanguages(true) as $config) {
            if (!$config['localizations']) {
                continue;
            }

            $pageIds = $this->getEditablePageIds($this->i18nl10n->getPageIdsOfRoot($config['rootId']));

            if (!$pageIds) {
                continue;
            }

            foreach ($config['localizations'] as $localization) {
                $count += (int) $this->connection->executeStatement(
                    'INSERT INTO tl_page_i18nl10n
                        (pid, sorting, tstamp, language, title, pageTitle, description, url, cssClass,
                         alias, i18nl10n_published, start, stop, dateFormat, timeFormat, datimFormat)
                    SELECT
                        p.id, p.sorting, ?, ?, p.title, p.pageTitle, p.description, p.url, p.cssClass,
                        p.alias, p.published, p.start, p.stop, p.dateFormat, p.timeFormat, p.datimFormat
                    FROM tl_page p
                    LEFT JOIN tl_page_i18nl10n i ON i.pid = p.id AND i.language = ?
                    WHERE p.id IN (?) AND i.id IS NULL',
                    [$time, $localization, $localization, $pageIds],
                    [null, null, null, ArrayParameterType::INTEGER],
                );
            }
        }

        return $count;
    }

    /**
     * @param list<int> $pageIds
     *
     * @return list<int>
     */
    private function getEditablePageIds(array $pageIds): array
    {
        if ($this->security->isGranted('ROLE_ADMIN')) {
            return $pageIds;
        }

        $types = $this->connection->fetchAllKeyValue(
            'SELECT id, type FROM tl_page WHERE id IN (?)',
            [$pageIds],
            [ArrayParameterType::INTEGER],
        );

        return array_values(array_filter(
            $pageIds,
            fn (int $id): bool => isset($types[$id])
                && $this->security->isGranted(ContaoCorePermissions::USER_CAN_ACCESS_PAGE, $id)
                && $this->security->isGranted(ContaoCorePermissions::USER_CAN_EDIT_PAGE, $id)
                && $this->security->isGranted(ContaoCorePermissions::USER_CAN_ACCESS_PAGE_TYPE, $types[$id]),
        ));
    }
}
