<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Preview;

use Contao\CoreBundle\Fragment\Reference\ContentElementReference;
use Contao\CoreBundle\Framework\ContaoFramework;
use ContaoBootstrap\Tab\Fragment\FragmentRowResolver;

use function is_string;

/**
 * Builds the entries of the static tab schema preview.
 *
 * The start flag is only set for the pane which wins in the frontend (the first one marked as start). A dropdown is
 * marked as start if it contains this pane.
 *
 * @psalm-type Pane = array{
 *     id: int,
 *     kind: 'pane',
 *     title: string,
 *     start: bool,
 *     children: list<never>,
 *     fragments: list<ContentElementReference>
 * }
 * @psalm-type Dropdown = array{
 *     id: int,
 *     kind: 'dropdown',
 *     title: string,
 *     start: bool,
 *     children: list<Pane>,
 *     fragments: list<never>
 * }
 * @psalm-type Entry = Pane|Dropdown
 */
final class TabSchemaBuilder
{
    // phpcs:disable SlevomatCodingStandard.TypeHints.ClassConstantTypeHint.MissingNativeTypeHint
    private const TYPE_PANE     = 'bs_tab_pane';
    private const TYPE_DROPDOWN = 'bs_tab_dropdown';
    // phpcs:enable SlevomatCodingStandard.TypeHints.ClassConstantTypeHint.MissingNativeTypeHint

    private readonly FragmentRowResolver $resolver;

    public function __construct(ContaoFramework $framework)
    {
        $this->resolver = new FragmentRowResolver($framework);
    }

    /**
     * @param iterable<ContentElementReference> $fragments
     *
     * @return array{entries: list<Entry>, shownId: int|null, path: list<string>}
     */
    public function build(iterable $fragments): array
    {
        $entries = [];
        $panes   = [];
        $start   = false;

        foreach ($fragments as $fragment) {
            $row  = $this->resolver->row($fragment);
            $type = $row['type'] ?? null;

            if ($type === self::TYPE_PANE) {
                $pane      = $this->createPane($fragment, $row, $start);
                $entries[] = $pane;
                $panes[]   = ['pane' => $pane, 'dropdown' => null];
            } elseif ($type === self::TYPE_DROPDOWN) {
                $dropdown  = $this->createDropdown($fragment, $row, $start);
                $entries[] = $dropdown;

                foreach ($dropdown['children'] as $pane) {
                    $panes[] = ['pane' => $pane, 'dropdown' => $dropdown];
                }
            }
        }

        $shown = $this->findShown($panes);

        return [
            'entries' => $entries,
            'shownId' => $shown['pane']['id'] ?? null,
            'path'    => $this->path($shown),
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return Pane
     */
    private function createPane(ContentElementReference $fragment, array $row, bool &$started): array
    {
        $start   = ! $started && (bool) ($row['bs_tab_active'] ?? false);
        $started = $started || $start;

        return [
            'id'        => (int) ($row['id'] ?? 0),
            'kind'      => 'pane',
            'title'     => $this->title($row),
            'start'     => $start,
            'children'  => [],
            'fragments' => $this->resolver->nestedFragments($fragment),
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return Dropdown
     */
    private function createDropdown(ContentElementReference $fragment, array $row, bool &$started): array
    {
        $children = [];
        $start    = false;

        foreach ($this->resolver->nestedFragments($fragment) as $child) {
            $childRow = $this->resolver->row($child);

            if (($childRow['type'] ?? null) !== self::TYPE_PANE) {
                continue;
            }

            $pane       = $this->createPane($child, $childRow, $started);
            $start      = $start || $pane['start'];
            $children[] = $pane;
        }

        return [
            'id'        => (int) ($row['id'] ?? 0),
            'kind'      => 'dropdown',
            'title'     => $this->title($row),
            'start'     => $start,
            'children'  => $children,
            'fragments' => [],
        ];
    }

    /**
     * The start pane or otherwise the first pane in document order.
     *
     * @param list<array{pane: Pane, dropdown: Dropdown|null}> $panes
     *
     * @return array{pane: Pane, dropdown: Dropdown|null}|null
     */
    private function findShown(array $panes): array|null
    {
        foreach ($panes as $candidate) {
            if ($candidate['pane']['start']) {
                return $candidate;
            }
        }

        return $panes[0] ?? null;
    }

    /**
     * @param array{pane: Pane, dropdown: Dropdown|null}|null $shown
     *
     * @return list<string>
     */
    private function path(array|null $shown): array
    {
        if ($shown === null) {
            return [];
        }

        if ($shown['dropdown'] === null) {
            return [$shown['pane']['title']];
        }

        return [$shown['dropdown']['title'], $shown['pane']['title']];
    }

    /**
     * The title as plain text. It is stored input encoded, the template escapes it.
     *
     * @param array<string, mixed> $row
     */
    private function title(array $row): string
    {
        $title = $row['bs_tab_title'] ?? '';

        return is_string($title) ? PlainText::fromInputEncoded($title) : '';
    }
}
