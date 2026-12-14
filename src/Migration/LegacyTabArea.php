<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Migration;

use ContaoBootstrap\Tab\View\Tab\Item\Dropdown;
use ContaoBootstrap\Tab\View\Tab\Navigation;

use function count;

/** A legacy tab area: a bs_tab_start element with its separators, its end element and the content in between. */
final readonly class LegacyTabArea
{
    /**
     * @param list<list<int>>    $sections         Element ids of each content section, ordered by sorting.
     * @param list<int>          $separatorIds     Ids of the separators of the area.
     * @param int|null           $endId            Id of the end element, null if the area is not closed.
     * @param bool               $wellFormed       False if the area can't be mapped unambiguously (overlapping or
     *                                             stray tab elements, ambiguous sorting, values exceeding the new
     *                                             columns, hidden, protected or scheduled start, separator or end
     *                                             elements).
     * @param array<int, string> $elementTemplates Custom templates of the separators and the end element by id.
     */
    public function __construct(
        public int $startId,
        public int $pid,
        public string $ptable,
        public Navigation $navigation,
        public array $sections,
        public array $separatorIds,
        public int|null $endId,
        public string $customTpl,
        public bool $wellFormed = true,
        public array $elementTemplates = [],
    ) {
    }

    /**
     * Count the tabs which get an own content section: normal tabs and dropdown entries.
     */
    public function leafCount(): int
    {
        $count = 0;

        foreach ($this->navigation->items() as $item) {
            $count += $item instanceof Dropdown ? count($item->items()) : 1;
        }

        return $count;
    }

    public function isMigratable(): bool
    {
        return $this->endId !== null
            && $this->wellFormed
            && $this->leafCount() === count($this->sections);
    }
}
