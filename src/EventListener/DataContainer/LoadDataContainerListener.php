<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\DataContainer;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Verstaerker\I18nl10nBundle\Classes\I18nl10n;

/**
 * Adds the language to content elements and the language flags to the back end lists.
 */
class LoadDataContainerListener
{
    private const FLAG_PATH = 'bundles/verstaerkeri18nl10n/img/flag_icons/';

    public function __construct(
        private readonly I18nl10n $i18nl10n,
        private readonly Connection $connection,
    ) {
    }

    /**
     * Wrap the label callbacks (registered by Contao at priority -16) to add the language flags.
     */
    #[AsHook('loadDataContainer', priority: -32)]
    public function addLabelFlags(string $table): void
    {
        switch ($table) {
            case 'tl_content':
                $this->wrapLabelCallback($table, fn (array $row, mixed $label): mixed => $this->addContentFlag($row, $label));
                break;

            case 'tl_article':
                $this->wrapLabelCallback($table, fn (array $row, mixed $label): mixed => $this->appendFlags($label, (int) $row['id'], 'tl_article'));
                break;

            case 'tl_news':
            case 'tl_calendar_events':
                $this->wrapLabelCallback($table, fn (array $row, mixed $label): mixed => $this->appendFlags($label, (int) $row['id'], $table));
                break;
        }
    }

    /**
     * Add the language field to all content element palettes.
     */
    #[AsCallback(table: 'tl_content', target: 'config.onload')]
    public function appendLanguageInput(DataContainer|null $dc = null): void
    {
        foreach ($GLOBALS['TL_DCA']['tl_content']['palettes'] as $key => $palette) {
            if ('__selector__' === $key || 'default' === $key || !\is_string($palette) || preg_match('/[,;]language(?=[,;]|$)/', $palette)) {
                continue;
            }

            $GLOBALS['TL_DCA']['tl_content']['palettes'][$key] = $palette.';{i18nl10n_legend:hide},language';
        }

        // Only offer the neutral language if the user is allowed to use it
        $user = $this->i18nl10n->getBackendUser();

        if ($user && !$user->isAdmin && !str_contains(implode(',', StringUtil::deserialize($user->i18nl10n_languages, true)), '::*')) {
            $GLOBALS['TL_DCA']['tl_content']['fields']['language']['eval']['includeBlankOption'] = false;
        }
    }

    /**
     * Language options based on the root page and the user permissions.
     */
    #[AsCallback(table: 'tl_content', target: 'fields.language.options')]
    public function contentLanguageOptions(DataContainer|null $dc = null): array
    {
        $record = $dc?->getCurrentRecord();
        $languages = null;

        if ($record && 'tl_article' === ($record['ptable'] ?? 'tl_article')) {
            $pageId = (int) $this->connection->fetchOne('SELECT pid FROM tl_article WHERE id = ?', [$record['pid']]);
            $languages = $pageId ? ($this->i18nl10n->getLanguagesByPageId($pageId, 'tl_page', true)['languages'] ?? []) : [];
        }

        $languages ??= $this->i18nl10n->getAvailableLanguages(true, true);
        $options = [];

        foreach ($languages as $language) {
            $options[$language] = $this->i18nl10n->getLanguageName($language).' ['.$language.']';
        }

        return $options;
    }

    private function wrapLabelCallback(string $table, \Closure $decorator): void
    {
        $vendorCallback = $GLOBALS['TL_DCA'][$table]['list']['label']['label_callback'] ?? null;

        if ($vendorCallback instanceof I18nl10nLabelCallback) {
            return;
        }

        $GLOBALS['TL_DCA'][$table]['list']['label']['label_callback'] = new I18nl10nLabelCallback($vendorCallback, $decorator);
    }

    private function addContentFlag(array $row, mixed $label): mixed
    {
        $language = (string) ($row['language'] ?? '');

        $flag = \sprintf(
            '<img class="i18nl10n_content_flag" src="%s" alt="" width="16" height="11"> [%s] ',
            $language ? self::FLAG_PATH.$language.'.png' : 'bundles/verstaerkeri18nl10n/img/i18nl10n.png',
            StringUtil::specialchars($language ? $this->i18nl10n->getLanguageName($language) : '*'),
        );

        if (\is_array($label)) {
            $label[0] = $flag.($label[0] ?? '');

            return $label;
        }

        return $flag.$label;
    }

    /**
     * Add a summary of the elements by language.
     */
    private function appendFlags(mixed $label, int $id, string $ptable): mixed
    {
        $items = $this->connection->fetchAllAssociative(
            'SELECT COUNT(id) AS items, language FROM tl_content WHERE pid = ? AND ptable = ? GROUP BY language',
            [$id, $ptable],
        );

        $flags = '';

        foreach ($items as $item) {
            $language = (string) $item['language'];

            $flags .= \sprintf(
                ' <img class="i18nl10n_article_flag" title="%s" src="%s" alt="" width="16" height="11">',
                StringUtil::specialchars(($language ? $this->i18nl10n->getLanguageName($language) : '*').': '.$item['items'].' '.($GLOBALS['TL_LANG']['tl_article']['elements'] ?? '')),
                $language ? self::FLAG_PATH.$language.'.png' : 'bundles/verstaerkeri18nl10n/img/i18nl10n.png',
            );
        }

        if ('' === $flags) {
            return $label;
        }

        if (\is_array($label)) {
            $label[0] = ($label[0] ?? '').$flags;

            return $label;
        }

        return $label.$flags;
    }
}
