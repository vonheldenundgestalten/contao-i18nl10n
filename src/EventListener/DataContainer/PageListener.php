<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\EventListener\DataContainer;

use Contao\CoreBundle\DataContainer\DataContainerOperation;
use Contao\CoreBundle\DataContainer\PaletteManipulator;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\CoreBundle\Intl\Locales;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Contao\DataContainer;
use Contao\Input;
use Contao\Message;
use Contao\PageModel;
use Contao\StringUtil;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Service\ResetInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Verstaerker\I18nl10nBundle\Classes\I18nl10n;

/**
 * Extends tl_page (formerly tl_page_l10n).
 */
class PageListener implements ResetInterface
{
    /**
     * IDs of the pages that are saved for the first time.
     *
     * @var array<int, true>
     */
    private array $newPages = [];

    public function __construct(
        private readonly I18nl10n $i18nl10n,
        private readonly Connection $connection,
        private readonly Locales $locales,
        private readonly Security $security,
        private readonly UrlGeneratorInterface $router,
        private readonly TranslatorInterface $translator,
    ) {
    }

    /**
     * Let Contao delete, restore and copy the localizations with their pages.
     */
    #[AsHook('loadDataContainer')]
    public function addChildTable(string $table): void
    {
        if ('tl_page' !== $table) {
            return;
        }

        $ctable = (array) ($GLOBALS['TL_DCA']['tl_page']['config']['ctable'] ?? []);

        if (!\in_array('tl_page_i18nl10n', $ctable, true)) {
            $ctable[] = 'tl_page_i18nl10n';
        }

        $GLOBALS['TL_DCA']['tl_page']['config']['ctable'] = $ctable;
    }

    /**
     * Apply the root page language to new pages.
     */
    #[AsCallback(table: 'tl_page', target: 'config.onload')]
    public function setDefaultLanguage(DataContainer|null $dc = null): void
    {
        if ('create' !== Input::get('act') || !Input::get('pid')) {
            return;
        }

        $parent = PageModel::findWithDetails(Input::get('pid'));

        if (null !== $parent && $parent->rootLanguage) {
            $GLOBALS['TL_DCA']['tl_page']['fields']['language']['default'] = $parent->rootLanguage;
        }
    }

    /**
     * If this installation has more than one root page, check if they all have a domain.
     */
    #[AsCallback(table: 'tl_page', target: 'config.onload')]
    public function displayDnsMessage(DataContainer|null $dc = null): void
    {
        if (Input::get('act') || $this->i18nl10n->countRootPages() < 2) {
            return;
        }

        $dns = [];

        foreach ($this->i18nl10n->getAllRootPages() as $root) {
            if (!$this->i18nl10n->getLocalizationsOfRoot($root)) {
                continue;
            }

            if ('' === $root['dns']) {
                Message::addInfo($GLOBALS['TL_LANG']['tl_page']['msg_missing_dns'] ?? 'Missing domain');
            } else {
                $dns[] = $root['dns'];
            }
        }

        if (\count(array_unique($dns)) < \count($dns)) {
            Message::addInfo($GLOBALS['TL_LANG']['tl_page']['msg_duplicated_dns'] ?? 'Duplicate domain');
        }
    }

    /**
     * Add the i18nl10n fields to the palettes.
     */
    #[AsCallback(table: 'tl_page', target: 'config.onload')]
    public function adjustPalettes(DataContainer|null $dc = null): void
    {
        // Localizations of root pages
        PaletteManipulator::create()
            ->addLegend('module_i18nl10n', 'language_legend', PaletteManipulator::POSITION_AFTER)
            ->addField('i18nl10n_localizations', 'module_i18nl10n', PaletteManipulator::POSITION_APPEND)
            ->applyToPalette('root', 'tl_page')
            ->applyToPalette('rootfallback', 'tl_page')
        ;

        // Publish state of the default language of regular pages
        foreach ($GLOBALS['TL_DCA']['tl_page']['palettes'] as $name => $palette) {
            if ('__selector__' === $name || !\is_string($palette) || \in_array($name, ['root', 'rootfallback'], true)) {
                continue;
            }

            PaletteManipulator::create()
                ->addField('i18nl10n_published', 'published', PaletteManipulator::POSITION_AFTER)
                ->applyToPalette($name, 'tl_page')
            ;
        }

        // Language options of the localizations
        $GLOBALS['TL_DCA']['tl_page']['fields']['i18nl10n_localizations']['fields']['language']['options'] = $this->getLanguageOptions();
    }

    /**
     * Set dns field to mandatory if there are multiple root pages.
     */
    #[AsCallback(table: 'tl_page', target: 'config.onload')]
    public function setDnsMandatory(DataContainer|null $dc = null): void
    {
        if ($this->i18nl10n->countRootPages() > 1) {
            $GLOBALS['TL_DCA']['tl_page']['fields']['dns']['eval']['mandatory'] = true;
        }
    }

    /**
     * Validate the localizations: remove empty entries, duplicates and the root language.
     */
    #[AsCallback(table: 'tl_page', target: 'fields.i18nl10n_localizations.save')]
    public function validateLocalizations(mixed $value, DataContainer $dc): string|null
    {
        $rootLanguage = (string) ($dc->getCurrentRecord()['language'] ?? Input::post('language') ?? '');
        $languages = [];
        $values = [];

        foreach (StringUtil::deserialize($value, true) as $row) {
            $language = \is_array($row) ? (string) ($row['language'] ?? '') : '';

            if ('' === $language || \in_array($language, $languages, true) || $language === $rootLanguage) {
                continue;
            }

            $languages[] = $language;
            $values[] = ['language' => $language];
        }

        return $values ? serialize($values) : null;
    }

    public function reset(): void
    {
        $this->newPages = [];
    }

    /**
     * Remember new pages, the time stamp is already set in the onsubmit_callback.
     */
    #[AsCallback(table: 'tl_page', target: 'config.onbeforesubmit')]
    public function rememberNewPage(array $values, DataContainer $dc): array
    {
        if ($dc->id && $this->isNewEntry((int) $dc->id)) {
            $this->newPages[(int) $dc->id] = true;
        }

        return $values;
    }

    /**
     * Automatically create the localizations of a new page.
     */
    #[AsCallback(table: 'tl_page', target: 'config.onsubmit')]
    public function generatePageL10n(DataContainer $dc): void
    {
        $record = $dc->getCurrentRecord();

        if (!$record || 'root' === $record['type'] || !isset($this->newPages[(int) $dc->id])) {
            return;
        }

        unset($this->newPages[(int) $dc->id]);

        $languages = $this->i18nl10n->getLanguagesByPageId((int) $record['pid'], 'tl_page', true);

        if (empty($languages['localizations'])) {
            return;
        }

        $useFolderUrl = (bool) $this->connection->fetchOne('SELECT useFolderUrl FROM tl_page WHERE id = ?', [$languages['rootId']]);
        $pageIds = $this->i18nl10n->getPageIdsOfRoot((int) $languages['rootId']);
        $alias = (string) $record['alias'];

        // Only use the last part of a folder alias
        if ($useFolderUrl) {
            $alias = substr($alias, (int) strrpos('/'.$alias, '/'));
        }

        $sorting = 0;

        foreach ($languages['localizations'] as $language) {
            // Skip existing localizations
            if ($this->connection->fetchOne('SELECT id FROM tl_page_i18nl10n WHERE pid = ? AND language = ?', [$dc->id, $language])) {
                continue;
            }

            // Create a folder alias based on the localized parent page
            $folder = '';

            if ($useFolderUrl) {
                $parent = $this->i18nl10n->findLocalization((int) $record['pid'], $language, false);

                if ($parent && '' !== (string) $parent['alias'] && !\in_array($parent['alias'], ['index', '/'], true)) {
                    $folder = $parent['alias'].'/';
                }
            }

            $localizedAlias = '' !== $alias ? $folder.$alias : '';

            // Make the alias unique within the language of the root page
            if ('' !== $localizedAlias && $this->connection->fetchOne(
                'SELECT id FROM tl_page_i18nl10n WHERE alias = ? AND language = ? AND pid IN (?)',
                [$localizedAlias, $language, $pageIds],
                [null, null, ArrayParameterType::INTEGER],
            )) {
                $localizedAlias .= '-'.$dc->id;
            }

            $sorting += 128;

            $this->connection->insert('tl_page_i18nl10n', [
                'pid' => $dc->id,
                'sorting' => $sorting,
                'tstamp' => time(),
                'language' => $language,
                'title' => $record['title'],
                'pageTitle' => $record['pageTitle'],
                'description' => (string) $record['description'],
                'cssClass' => $record['cssClass'],
                'alias' => $localizedAlias,
                'i18nl10n_published' => $record['published'] ? '1' : '',
                'start' => $record['start'],
                'stop' => $record['stop'],
                'dateFormat' => $record['dateFormat'],
                'timeFormat' => $record['timeFormat'],
                'datimFormat' => $record['datimFormat'],
            ]);
        }
    }

    /**
     * Update the language of the sub pages of a saved root page.
     */
    #[AsCallback(table: 'tl_page', target: 'config.onsubmit')]
    public function updateDefaultLanguage(DataContainer $dc): void
    {
        $record = $dc->getCurrentRecord();

        if (!$record || 'root' !== $record['type']) {
            return;
        }

        $childIds = array_diff($this->i18nl10n->getPageIdsOfRoot((int) $record['id']), [(int) $record['id']]);

        if ($childIds) {
            $this->connection->executeStatement(
                'UPDATE tl_page SET language = ? WHERE id IN (?)',
                [$record['language'], $childIds],
                [null, ArrayParameterType::INTEGER],
            );
        }
    }

    /**
     * Link to the localizations of a page.
     */
    #[AsCallback(table: 'tl_page', target: 'list.operations.page_i18nl10n.button')]
    public function editL10nButton(DataContainerOperation $operation): void
    {
        $row = $operation->getRecord();

        if (!$row || !$this->security->isGranted(ContaoCorePermissions::USER_CAN_ACCESS_MODULE, 'i18nl10n')) {
            $operation->hide();

            return;
        }

        $operation->setUrl($this->router->generate('contao_backend', ['do' => 'i18nl10n', 'pn' => $row['id']]));
        $operation['label'] = 'L10N';
        $operation['title'] = \sprintf($this->translator->trans('MSC.editL10n', [], 'contao_default'), '"'.$row['title'].'"');
        $operation['icon'] = 'bundles/verstaerkeri18nl10n/img/'.(($row['i18nl10n_published'] ?? '1') ? 'i18nl10n.png' : 'i18nl10n_invisible.png');
    }

    /**
     * Language options (two letter primary languages).
     *
     * @return array<string, string>
     */
    public function getLanguageOptions(): array
    {
        $languages = array_filter(
            $this->locales->getLanguages(),
            static fn (string $key): bool => 2 === \strlen($key),
            ARRAY_FILTER_USE_KEY,
        );

        asort($languages);

        return $languages;
    }

    private function isNewEntry(int $id): bool
    {
        return 0 === (int) $this->connection->fetchOne('SELECT tstamp FROM tl_page WHERE id = ?', [$id]);
    }
}
