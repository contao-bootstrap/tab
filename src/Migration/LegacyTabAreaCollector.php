<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Migration;

use ContaoBootstrap\Tab\View\Tab\Item\Dropdown;
use ContaoBootstrap\Tab\View\Tab\Item\NavItem;
use ContaoBootstrap\Tab\View\Tab\Navigation;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

use function array_count_values;
use function array_key_exists;
use function array_map;
use function in_array;
use function preg_match_all;
use function serialize;
use function strlen;

/** Collects the legacy tab areas (bs_tab_start, bs_tab_separator, bs_tab_end) and evaluates them for migration. */
final class LegacyTabAreaCollector
{
    // phpcs:disable SlevomatCodingStandard.TypeHints.ClassConstantTypeHint.MissingNativeTypeHint
    private const TYPE_START     = 'bs_tab_start';
    private const TYPE_SEPARATOR = 'bs_tab_separator';
    private const TYPE_END       = 'bs_tab_end';

    /** Length of the columns bs_tab_title and cssID. */
    private const MAX_LENGTH = 255;
    // phpcs:enable SlevomatCodingStandard.TypeHints.ClassConstantTypeHint.MissingNativeTypeHint

    public function __construct(private readonly Connection $connection)
    {
    }

    /** @return list<LegacyTabArea> */
    public function collect(): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM tl_content WHERE type = :type ORDER BY pid, ptable, sorting, id',
            ['type' => self::TYPE_START],
        );

        return array_map(fn (array $row): LegacyTabArea => $this->createArea($row), $rows);
    }

    public function forStart(int $startId): LegacyTabArea|null
    {
        $row = $this->connection->fetchAssociative(
            'SELECT * FROM tl_content WHERE id = :id AND type = :type',
            ['id' => $startId, 'type' => self::TYPE_START],
        );

        if ($row === false) {
            return null;
        }

        return $this->createArea($row);
    }

    /** @param array<string, mixed> $start */
    private function createArea(array $start): LegacyTabArea
    {
        $startId    = (int) $start['id'];
        $navigation = Navigation::fromSerialized((string) $start['bs_tabs'], (string) $startId);
        $rows       = $this->connection->fetchAllAssociative(
            'SELECT id, type, sorting, bs_tab_parent, customTpl, invisible, start, stop, protected, guests
             FROM tl_content
             WHERE pid = :pid AND ptable = :ptable AND sorting >= :sorting AND id != :id
             ORDER BY sorting, id',
            [
                'pid'     => $start['pid'],
                'ptable'  => $start['ptable'],
                'sorting' => $start['sorting'],
                'id'      => $startId,
            ],
        );

        $sections     = [];
        $section      = [];
        $separatorIds = [];
        $endId        = null;
        $types        = [];
        $parents      = [];
        $boundaries   = [(int) $start['sorting']];
        $templates    = [];
        $visible      = $this->isAlwaysVisible($start);

        foreach ($rows as $row) {
            $elementId           = (int) $row['id'];
            $types[$elementId]   = (string) $row['type'];
            $parents[$elementId] = (int) $row['bs_tab_parent'];
            $isOwnElement        = $parents[$elementId] === $startId;

            if (
                $isOwnElement
                && ($types[$elementId] === self::TYPE_END || $types[$elementId] === self::TYPE_SEPARATOR)
            ) {
                $visible = $visible && $this->isAlwaysVisible($row);

                if ((string) $row['customTpl'] !== '') {
                    $templates[$elementId] = (string) $row['customTpl'];
                }
            }

            if ($isOwnElement && $types[$elementId] === self::TYPE_END) {
                $endId        = $elementId;
                $boundaries[] = (int) $row['sorting'];
                break;
            }

            if ($isOwnElement && $types[$elementId] === self::TYPE_SEPARATOR) {
                $separatorIds[] = $elementId;
                $boundaries[]   = (int) $row['sorting'];
                $sections[]     = $section;
                $section        = [];
                continue;
            }

            $section[] = $elementId;
        }

        $sections[] = $section;

        $wellFormed = $visible
            && $this->hasUniqueBoundaries($boundaries, $rows, (int) $start['sorting'])
            && $this->hasNoStrayElements($startId, $separatorIds, $endId)
            && $this->hasBalancedSections($sections, $types, $parents)
            && $this->fitsIntoColumns($navigation);

        return new LegacyTabArea(
            $startId,
            (int) $start['pid'],
            (string) $start['ptable'],
            $navigation,
            $sections,
            $separatorIds,
            $endId,
            (string) $start['customTpl'],
            $wellFormed,
            $templates,
        );
    }

    /**
     * The legacy frontend skips hidden, protected or scheduled start, separator and end elements, which changes the
     * assignment of content to tabs. Migrating such an area would change what visitors see.
     *
     * @param array<string, mixed> $row
     */
    private function isAlwaysVisible(array $row): bool
    {
        return ! $row['invisible']
            && $this->isEmptyTimestamp($row['start'])
            && $this->isEmptyTimestamp($row['stop'])
            && ! $row['protected']
            && ! $row['guests'];
    }

    /** Contao stores "no value" of the start and stop columns as an empty string or 0. */
    private function isEmptyTimestamp(mixed $value): bool
    {
        return $value === null || $value === '' || $value === '0' || $value === 0;
    }

    /**
     * Elements sharing the sorting value of the start, a separator or the end can't be assigned to a section
     * unambiguously.
     *
     * @param list<int>                  $boundaries
     * @param list<array<string, mixed>> $rows
     */
    private function hasUniqueBoundaries(array $boundaries, array $rows, int $startSorting): bool
    {
        $sortings   = array_map(static fn (array $row): int => (int) $row['sorting'], $rows);
        $sortings[] = $startSorting;
        $counts     = array_count_values($sortings);

        foreach ($boundaries as $sorting) {
            if ($counts[$sorting] > 1) {
                return false;
            }
        }

        return true;
    }

    /**
     * Every separator and end element referencing the start has to be part of the area.
     *
     * @param list<int> $separatorIds
     */
    private function hasNoStrayElements(int $startId, array $separatorIds, int|null $endId): bool
    {
        $ids = $this->connection->fetchFirstColumn(
            'SELECT id FROM tl_content WHERE bs_tab_parent = :parent AND type IN (:types)',
            ['parent' => $startId, 'types' => [self::TYPE_SEPARATOR, self::TYPE_END]],
            ['types' => ArrayParameterType::STRING],
        );

        foreach ($ids as $elementId) {
            $elementId = (int) $elementId;
            if ($elementId !== $endId && ! in_array($elementId, $separatorIds, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Nested legacy tab areas have to be completely inside of one section, otherwise moving the section content
     * would tear them apart.
     *
     * @param list<list<int>>   $sections
     * @param array<int,string> $types
     * @param array<int,int>    $parents
     */
    private function hasBalancedSections(array $sections, array $types, array $parents): bool
    {
        foreach ($sections as $section) {
            /** @var array<int, bool> $closed Nested start ids and whether their end element was found. */
            $closed = [];

            foreach ($section as $elementId) {
                $type = $types[$elementId];

                if ($type === self::TYPE_START) {
                    $closed[$elementId] = false;
                    continue;
                }

                if ($type !== self::TYPE_SEPARATOR && $type !== self::TYPE_END) {
                    continue;
                }

                $parent = $parents[$elementId];
                if (! array_key_exists($parent, $closed) || $closed[$parent]) {
                    return false;
                }

                $closed[$parent] = $type === self::TYPE_END;
            }

            if (in_array(false, $closed, true)) {
                return false;
            }
        }

        return true;
    }

    private function fitsIntoColumns(Navigation $navigation): bool
    {
        foreach ($navigation->items() as $item) {
            if (! $this->fitsItemIntoColumns($item)) {
                return false;
            }

            if (! $item instanceof Dropdown) {
                continue;
            }

            foreach ($item->items() as $child) {
                if (! $this->fitsItemIntoColumns($child)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function fitsItemIntoColumns(NavItem $item): bool
    {
        // Count characters as the column does, without depending on ext-mbstring.
        return preg_match_all('/./su', $item->title()) <= self::MAX_LENGTH
            && strlen(serialize([$item->cssId(), ''])) <= self::MAX_LENGTH;
    }
}
