<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Preview;

use function count;

/**
 * Detects configuration problems of a tab structure which are not visible in the static schema.
 *
 * A hint is returned as translation key of the MSC domain together with the arguments of the message, so the caller
 * is responsible for the translation. Titles passed as arguments are decoded plain text (they are stored input
 * encoded), so the output has to be escaped.
 *
 * @psalm-import-type TreeLeaf from TabTreeSource
 * @psalm-import-type TreeRow from TabTreeSource
 * @psalm-type Hint = array{key: string, args: list<string>}
 */
final class TabHints
{
    // phpcs:disable SlevomatCodingStandard.TypeHints.ClassConstantTypeHint.MissingNativeTypeHint
    private const TYPE_PANE     = 'bs_tab_pane';
    private const TYPE_DROPDOWN = 'bs_tab_dropdown';

    public const EMPTY_DROPDOWN           = 'MSC.bs_tab_hint_empty_dropdown';
    public const MULTIPLE_START           = 'MSC.bs_tab_hint_multiple_start';
    public const START_IN_HIDDEN_DROPDOWN = 'MSC.bs_tab_hint_start_in_hidden_dropdown';
    // phpcs:enable SlevomatCodingStandard.TypeHints.ClassConstantTypeHint.MissingNativeTypeHint

    public function __construct(private readonly TabTreeSource $source)
    {
    }

    /**
     * Hints of a tab wrapper.
     *
     * @return list<Hint>
     */
    public function forElement(int $elementId): array
    {
        $hints         = [];
        $visibleStarts = 0;
        $hiddenStart   = false;

        foreach ($this->source->children($elementId) as $row) {
            if ($row['type'] === self::TYPE_PANE) {
                $visibleStarts += $row['published'] && $row['start'] ? 1 : 0;

                continue;
            }

            if ($row['type'] !== self::TYPE_DROPDOWN) {
                continue;
            }

            if ($row['published'] && $this->visiblePanes($row['children']) === []) {
                $hints[] = ['key' => self::EMPTY_DROPDOWN, 'args' => [PlainText::fromInputEncoded($row['title'])]];
            }

            $starts = count($this->startPanes($row['children']));

            if ($row['published']) {
                $visibleStarts += $starts;
            } elseif ($starts > 0) {
                $hiddenStart = true;
            }
        }

        if ($visibleStarts > 1) {
            $hints[] = ['key' => self::MULTIPLE_START, 'args' => []];
        }

        if ($hiddenStart) {
            $hints[] = ['key' => self::START_IN_HIDDEN_DROPDOWN, 'args' => []];
        }

        return $hints;
    }

    /**
     * Hints of a tab dropdown itself.
     *
     * @return list<Hint>
     */
    public function forDropdown(int $dropdownId, string $title): array
    {
        if ($this->visiblePanes($this->source->children($dropdownId)) !== []) {
            return [];
        }

        return [['key' => self::EMPTY_DROPDOWN, 'args' => [PlainText::fromInputEncoded($title)]]];
    }

    /**
     * @param list<TreeRow|TreeLeaf> $rows
     *
     * @return list<TreeRow|TreeLeaf>
     */
    private function visiblePanes(array $rows): array
    {
        $panes = [];

        foreach ($rows as $row) {
            if ($row['type'] !== self::TYPE_PANE || ! $row['published']) {
                continue;
            }

            $panes[] = $row;
        }

        return $panes;
    }

    /**
     * @param list<TreeRow|TreeLeaf> $rows
     *
     * @return list<TreeRow|TreeLeaf>
     */
    private function startPanes(array $rows): array
    {
        $panes = [];

        foreach ($this->visiblePanes($rows) as $row) {
            if (! $row['start']) {
                continue;
            }

            $panes[] = $row;
        }

        return $panes;
    }
}
