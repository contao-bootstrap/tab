<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Preview;

use Doctrine\DBAL\Connection;
use Override;

use function array_map;
use function time;

/**
 * Reads the tab structure straight from tl_content.
 *
 * @psalm-import-type TreeLeaf from TabTreeSource
 * @psalm-import-type TreeRow from TabTreeSource
 */
final class DbalTabTreeSource implements TabTreeSource
{
    // phpcs:disable SlevomatCodingStandard.TypeHints.ClassConstantTypeHint.MissingNativeTypeHint
    private const TYPE_DROPDOWN = 'bs_tab_dropdown';
    // phpcs:enable SlevomatCodingStandard.TypeHints.ClassConstantTypeHint.MissingNativeTypeHint

    public function __construct(private readonly Connection $connection)
    {
    }

    /** {@inheritDoc} */
    #[Override]
    public function children(int $parentId): array
    {
        $children = [];

        foreach ($this->fetch($parentId) as $row) {
            $fields = $this->fields($row);

            $children[] = [
                ...$fields,
                'children' => $fields['type'] === self::TYPE_DROPDOWN ? $this->leaves($fields['id']) : [],
            ];
        }

        return $children;
    }

    /** @return list<TreeLeaf> */
    private function leaves(int $parentId): array
    {
        return array_map($this->createLeaf(...), $this->fetch($parentId));
    }

    /** @return list<array<string, mixed>> */
    private function fetch(int $parentId): array
    {
        return $this->connection->fetchAllAssociative(
            'SELECT id, type, bs_tab_title, bs_tab_active, invisible, start, stop FROM tl_content'
            . ' WHERE pid = :pid AND ptable = :ptable ORDER BY sorting, id',
            ['pid' => $parentId, 'ptable' => 'tl_content'],
        );
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return TreeLeaf
     */
    private function createLeaf(array $row): array
    {
        return [...$this->fields($row), 'children' => []];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array{id: int, type: string, title: string, published: bool, start: bool}
     */
    private function fields(array $row): array
    {
        return [
            'id'        => (int) $row['id'],
            'type'      => (string) $row['type'],
            'title'     => (string) $row['bs_tab_title'],
            'published' => $this->isPublished($row, time()),
            'start'     => (bool) $row['bs_tab_active'],
        ];
    }

    /** @param array<string, mixed> $row */
    private function isPublished(array $row, int $now): bool
    {
        if ((bool) ($row['invisible'] ?? false)) {
            return false;
        }

        $start = $this->timestamp($row['start'] ?? null);
        $stop  = $this->timestamp($row['stop'] ?? null);

        return ($start === null || $start <= $now) && ($stop === null || $stop > $now);
    }

    /** Contao stores "no value" as an empty string or 0. */
    private function timestamp(mixed $value): int|null
    {
        if ($value === null || $value === '' || $value === '0' || $value === 0) {
            return null;
        }

        return (int) $value;
    }
}
