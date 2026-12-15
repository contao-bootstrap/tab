<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Migration;

use Contao\CoreBundle\Migration\AbstractMigration;
use Contao\CoreBundle\Migration\MigrationResult;
use ContaoBootstrap\Tab\View\Tab\Item\Dropdown;
use ContaoBootstrap\Tab\View\Tab\Item\NavItem;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use LogicException;
use Override;

use function array_diff;
use function array_filter;
use function array_keys;
use function array_map;
use function array_shift;
use function count;
use function implode;
use function serialize;
use function sprintf;
use function time;

/**
 * Migrates the legacy tab areas (bs_tab_start, bs_tab_separator, bs_tab_end) to nested elements
 * (bs_tab_wrapper > bs_tab_pane | bs_tab_dropdown > bs_tab_pane).
 *
 * Only areas where the number of tabs matches the number of content sections are migrated. All other areas are kept
 * untouched.
 */
final class TabWrapperMigration extends AbstractMigration
{
    // phpcs:disable SlevomatCodingStandard.TypeHints.ClassConstantTypeHint.MissingNativeTypeHint
    private const SORTING_STEP = 128;

    private const REQUIRED_COLUMNS = [
        'bs_tabs',
        'bs_tab_parent',
        'bs_tab_title',
        'bs_tab_active',
        'cssid',
        'customtpl',
    ];
    // phpcs:enable SlevomatCodingStandard.TypeHints.ClassConstantTypeHint.MissingNativeTypeHint

    /** @var array{areas: int, panes: int, dropdowns: int, elements: int} */
    private array $statistics = ['areas' => 0, 'panes' => 0, 'dropdowns' => 0, 'elements' => 0];

    public function __construct(
        private readonly Connection $connection,
        private readonly LegacyTabAreaCollector $collector,
        private readonly bool $enableMigration = false,
    ) {
    }

    #[Override]
    public function shouldRun(): bool
    {
        if (! $this->enableMigration || ! $this->hasRequiredSchema()) {
            return false;
        }

        foreach ($this->collector->collect() as $area) {
            if ($area->isMigratable()) {
                return true;
            }
        }

        return false;
    }

    #[Override]
    public function run(): MigrationResult
    {
        $this->statistics = ['areas' => 0, 'panes' => 0, 'dropdowns' => 0, 'elements' => 0];
        $startIds         = array_map(
            static fn (LegacyTabArea $area): int => $area->startId,
            $this->collector->collect(),
        );
        $messages         = [];
        $skipped          = [];

        foreach ($startIds as $startId) {
            // Read the area again, previous migrations may have moved it into another parent.
            $area = $this->collector->forStart($startId);
            if ($area === null) {
                continue;
            }

            if (! $area->isMigratable()) {
                $skipped[] = sprintf(
                    'tab area %s (%s/%s) skipped: %s',
                    $area->startId,
                    $area->ptable,
                    $area->pid,
                    $this->skipReason($area),
                );
                continue;
            }

            $this->connection->transactional(fn () => $this->migrateArea($area));

            $messages = [...$messages, ...$this->removedTemplateMessages($area)];
        }

        $summary = sprintf(
            'Migrated %s tab areas to nested elements: created %s panes and %s dropdowns, moved %s elements.',
            $this->statistics['areas'],
            $this->statistics['panes'],
            $this->statistics['dropdowns'],
            $this->statistics['elements'],
        );

        return $this->createResult(true, implode("\n", [$summary, ...$messages, ...$skipped]));
    }

    private function skipReason(LegacyTabArea $area): string
    {
        if (! $area->wellFormed) {
            return 'hidden, protected or scheduled tab elements, overlapping areas, ambiguous sorting'
                . ' or too long values';
        }

        return sprintf('%s tabs, %s sections', $area->leafCount(), count($area->sections));
    }

    /** @return list<string> */
    private function removedTemplateMessages(LegacyTabArea $area): array
    {
        $templates = $area->elementTemplates;
        if ($area->customTpl !== '') {
            $templates = [$area->startId => $area->customTpl] + $templates;
        }

        $messages = [];
        foreach ($templates as $elementId => $template) {
            $messages[] = sprintf(
                '%s element %s (%s/%s): custom template %s removed',
                match ($elementId) {
                    $area->startId => 'start',
                    $area->endId => 'end',
                    default => 'separator',
                },
                $elementId,
                $area->ptable,
                $area->pid,
                $template,
            );
        }

        return $messages;
    }

    private function hasRequiredSchema(): bool
    {
        $schemaManager = $this->connection->createSchemaManager();
        if (! $schemaManager->tablesExist(['tl_content'])) {
            return false;
        }

        // The column list is indexed by the lower case column names.
        $columns = array_keys($schemaManager->listTableColumns('tl_content'));

        return array_diff(self::REQUIRED_COLUMNS, $columns) === [];
    }

    private function migrateArea(LegacyTabArea $area): void
    {
        $this->connection->update(
            'tl_content',
            ['type' => 'bs_tab_wrapper', 'customTpl' => ''],
            ['id' => $area->startId],
        );

        $sections = $area->sections;
        $sorting  = 0;

        foreach ($area->navigation->items() as $item) {
            // A dropdown without entries has no content section and is dropped.
            if ($item instanceof Dropdown && $item->items() === []) {
                continue;
            }

            $sorting += self::SORTING_STEP;

            if (! $item instanceof Dropdown) {
                $this->createPane($area->startId, $sorting, $item, $sections);
                continue;
            }

            $dropdownId = $this->createElement('bs_tab_dropdown', $area->startId, $sorting, $item, false);
            $this->statistics['dropdowns']++;

            $childSorting = 0;
            foreach ($item->items() as $child) {
                $childSorting += self::SORTING_STEP;
                $this->createPane($dropdownId, $childSorting, $child, $sections);
            }
        }

        if ($sections !== []) {
            throw new LogicException(sprintf('Tab area %s has unassigned content sections.', $area->startId));
        }

        $this->connection->executeStatement(
            'DELETE FROM tl_content WHERE id IN (:ids)',
            ['ids' => array_filter([...$area->separatorIds, $area->endId])],
            ['ids' => ArrayParameterType::INTEGER],
        );

        $this->statistics['areas']++;
    }

    /** @param list<list<int>> $sections Remaining content sections, the first one is assigned to the pane. */
    private function createPane(int $parentId, int $sorting, NavItem $item, array &$sections): void
    {
        $section = array_shift($sections);
        if ($section === null) {
            throw new LogicException(sprintf('Missing content section for tab "%s".', $item->title()));
        }

        $paneId = $this->createElement('bs_tab_pane', $parentId, $sorting, $item, $item->active());
        $this->statistics['panes']++;

        $elementSorting = 0;
        foreach ($section as $elementId) {
            $elementSorting += self::SORTING_STEP;
            $this->connection->update(
                'tl_content',
                ['pid' => $paneId, 'ptable' => 'tl_content', 'sorting' => $elementSorting],
                ['id' => $elementId],
            );
            $this->statistics['elements']++;
        }
    }

    private function createElement(string $type, int $parentId, int $sorting, NavItem $item, bool $active): int
    {
        $this->connection->insert(
            'tl_content',
            [
                'pid'           => $parentId,
                'ptable'        => 'tl_content',
                'sorting'       => $sorting,
                'tstamp'        => time(),
                'type'          => $type,
                'bs_tab_title'  => $item->title(),
                'bs_tab_active' => $active ? '1' : '',
                'cssID'         => serialize([$item->cssId(), '']),
            ],
        );

        return (int) $this->connection->lastInsertId();
    }
}
