<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\EventListener\DataContainer;

use Contao\Backend;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\CoreBundle\Slug\Slug;
use Contao\DataContainer;
use Contao\Input;
use Contao\Message;
use Contao\PageModel;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Verstaerker\I18nl10nBundle\Classes\I18nl10n;

/**
 * Callbacks of tl_page_i18nl10n.
 */
class PageI18nl10nListener
{
    private const FLAG_PATH = 'bundles/verstaerkeri18nl10n/img/flag_icons/';

    public function __construct(
        private readonly I18nl10n $i18nl10n,
        private readonly Connection $connection,
        private readonly Slug $slug,
    ) {
    }

    #[AsCallback(table: 'tl_page_i18nl10n', target: 'config.onload')]
    public function onLoad(DataContainer|null $dc = null): void
    {
        Backend::addPagesBreadcrumb();

        $user = $this->i18nl10n->getBackendUser();

        // Restrict the page tree
        if ($user && !$user->isAdmin) {
            $GLOBALS['TL_DCA']['tl_page']['list']['sorting']['root'] = $user->pagemounts ?: [0];
        }

        $hasLocalizations = false;

        foreach ($this->i18nl10n->getAvailableLanguages() as $root) {
            if ($root['localizations']) {
                $hasLocalizations = true;
                break;
            }
        }

        // Localizations can only be created if languages are defined
        if (!$hasLocalizations) {
            $GLOBALS['TL_DCA']['tl_page_i18nl10n']['config']['closed'] = true;
            unset($GLOBALS['TL_DCA']['tl_page_i18nl10n']['list']['global_operations']['localize_all']);
        }

        if (!Input::get('act')) {
            $this->displayLanguageMessage();
        }

        $this->modifyPalette($dc);
    }

    /**
     * Language options based on the root page, already used languages and user permissions.
     */
    #[AsCallback(table: 'tl_page_i18nl10n', target: 'fields.language.options')]
    public function languageOptions(DataContainer|null $dc = null): array
    {
        $record = $dc?->getCurrentRecord();

        if (!$record) {
            return [];
        }

        $languages = $this->i18nl10n->getLanguagesByPageId((int) $record['pid'], 'tl_page', true);
        $siblings = $this->connection->fetchFirstColumn(
            'SELECT language FROM tl_page_i18nl10n WHERE pid = ? AND id != ?',
            [$record['pid'], $record['id']],
        );

        $options = [];

        foreach ($languages['localizations'] ?? [] as $language) {
            if (!\in_array($language, $siblings, true)) {
                $options[$language] = $this->i18nl10n->getLanguageName($language).' ['.$language.']';
            }
        }

        return $options;
    }

    /**
     * Auto-generate the alias if it has not been set yet.
     */
    #[AsCallback(table: 'tl_page_i18nl10n', target: 'fields.alias.save')]
    public function generateAlias(mixed $value, DataContainer $dc): string
    {
        $record = $dc->getCurrentRecord();
        $language = (string) (Input::post('language') ?: ($record['language'] ?? ''));
        $value = (string) $value;
        $autoAlias = false;

        if ('' === $value) {
            $autoAlias = true;
            $title = (string) (Input::post('title') ?: ($record['title'] ?? ''));
            $value = $this->slug->generate(StringUtil::restoreBasicEntities($title), (int) $record['pid']);

            // Use the localized alias of the parent page as folder
            $page = PageModel::findWithDetails($record['pid']);

            if ($page && $page->pid && ($parent = $this->i18nl10n->findLocalization((int) $page->pid, $language, false))) {
                $parentPage = PageModel::findById($page->pid);

                if ($parentPage && 'root' !== $parentPage->type && '' !== (string) $parent['alias'] && !\in_array($parent['alias'], ['index', '/'], true)) {
                    $value = $parent['alias'].'/'.$value;
                }
            }
        }

        // Check whether the alias exists in the same root page and language
        $page = PageModel::findWithDetails($record['pid']);
        $rootIds = $page ? $this->i18nl10n->getPageIdsOfRoot((int) $page->rootId) : [];

        $duplicates = array_filter(
            $this->connection->fetchFirstColumn(
                'SELECT pid FROM tl_page_i18nl10n WHERE alias = ? AND language = ? AND id != ?',
                [$value, $language, $dc->id],
            ),
            static fn ($pid): bool => \in_array((int) $pid, $rootIds, true),
        );

        if ($duplicates) {
            if (!$autoAlias) {
                throw new \Exception(\sprintf($GLOBALS['TL_LANG']['ERR']['aliasExists'] ?? 'The alias "%s" already exists.', $value));
            }

            $value .= '-'.$dc->id;
        }

        return $value;
    }

    /**
     * Show the language and the publishing status in the tree.
     */
    #[AsCallback(table: 'tl_page_i18nl10n', target: 'list.label.label')]
    public function labelCallback(array $row, string $label = '', DataContainer|null $dc = null, string $imageAttribute = '', bool $returnImage = false, bool $protected = false): string
    {
        return \sprintf(
            '<span class="i18nl10n_page"><img class="i18nl10n_flag" src="%s" alt="" width="16" height="11"> %s [%s]</span>',
            self::FLAG_PATH.$row['language'].($row['i18nl10n_published'] ? '.png' : '_invisible.png'),
            StringUtil::specialchars($row['title']),
            StringUtil::specialchars($this->i18nl10n->getLanguageName((string) $row['language'])),
        );
    }

    /**
     * Display a message if no languages are set up.
     */
    private function displayLanguageMessage(): void
    {
        $languages = $this->i18nl10n->getAvailableLanguages();

        if (!$languages) {
            Message::addError(\sprintf($GLOBALS['TL_LANG']['tl_page_i18nl10n']['msg_no_root'] ?? 'No root page found.', $GLOBALS['TL_LANG']['MOD']['page'][0] ?? 'Site structure'));

            return;
        }

        $count = 0;
        $info = false;

        foreach ($languages as $root) {
            $count += \count($root['localizations']);

            if (!$root['localizations']) {
                $info = true;
            }
        }

        if (!$count) {
            Message::addError(\sprintf($GLOBALS['TL_LANG']['tl_page_i18nl10n']['msg_no_languages'] ?? 'No languages defined.', $GLOBALS['TL_LANG']['MOD']['page'][0] ?? 'Site structure'));
        } elseif ($info && isset($GLOBALS['TL_LANG']['tl_page_i18nl10n']['msg_some_languages'])) {
            Message::addInfo($GLOBALS['TL_LANG']['tl_page_i18nl10n']['msg_some_languages']);
        }
    }

    /**
     * Adjust the palette to the type of the parent page.
     */
    private function modifyPalette(DataContainer|null $dc): void
    {
        if (!$dc?->id || 'edit' !== Input::get('act')) {
            return;
        }

        $type = $this->connection->fetchOne(
            'SELECT type FROM tl_page WHERE id = (SELECT pid FROM tl_page_i18nl10n WHERE id = ?)',
            [$dc->id],
        );

        $GLOBALS['TL_DCA']['tl_page_i18nl10n']['palettes']['default'] = match ($type) {
            'redirect' => '{i18nl10n_menuLegend},title,alias;{i18nl10n_metaLegend},pageTitle;{redirect_legend},url;{publish_legend},start,stop;{i18nl10n_legend},language,i18nl10n_published',
            'forward' => '{i18nl10n_menuLegend},title,alias;{i18nl10n_metaLegend},pageTitle;{publish_legend},start,stop;{i18nl10n_legend},language,i18nl10n_published',
            'root' => '{i18nl10n_menuLegend},title,alias;{i18nl10n_metaLegend},pageTitle;{i18nl10n_timeLegend:hide},dateFormat,timeFormat,datimFormat;{publish_legend},start,stop;{i18nl10n_legend},language,i18nl10n_published',
            default => $GLOBALS['TL_DCA']['tl_page_i18nl10n']['palettes']['default'],
        };
    }
}
