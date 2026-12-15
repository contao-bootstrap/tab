<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Preview;

/**
 * Provides the tab structure below an element independent of the current visibility.
 *
 * @psalm-type TreeLeaf = array{
 *     id: int,
 *     type: string,
 *     title: string,
 *     published: bool,
 *     start: bool,
 *     children: list<never>
 * }
 * @psalm-type TreeRow = array{
 *     id: int,
 *     type: string,
 *     title: string,
 *     published: bool,
 *     start: bool,
 *     children: list<TreeLeaf>
 * }
 */
interface TabTreeSource
{
    /**
     * All children (also unpublished ones) of the parent element, dropdowns including their panes.
     *
     * @return list<TreeRow>
     */
    public function children(int $parentId): array;
}
