<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\View\Tab;

use Contao\Controller;
use Contao\CoreBundle\Fragment\Reference\ContentElementReference;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\StringUtil;
use ContaoBootstrap\Tab\Fragment\FragmentRowResolver;
use ContaoBootstrap\Tab\View\Tab\Item\Dropdown;
use ContaoBootstrap\Tab\View\Tab\Item\NavItem;

use function in_array;
use function is_array;
use function is_string;

/** Builds the tab navigation from the nested fragments of a tab wrapper. */
final class NestedNavigationBuilder
{
    // phpcs:disable SlevomatCodingStandard.TypeHints.ClassConstantTypeHint.MissingNativeTypeHint
    public const PROPERTY_CSS_ID     = 'tab_css_id';
    public const PROPERTY_NAV_CSS_ID = 'tab_nav_css_id';
    public const PROPERTY_ACTIVE     = 'tab_active';
    public const PROPERTY_FADE       = 'tab_fade';

    private const TYPE_PANE     = 'bs_tab_pane';
    private const TYPE_DROPDOWN = 'bs_tab_dropdown';
    // phpcs:enable SlevomatCodingStandard.TypeHints.ClassConstantTypeHint.MissingNativeTypeHint

    private readonly FragmentRowResolver $resolver;

    public function __construct(private readonly ContaoFramework $framework)
    {
        $this->resolver = new FragmentRowResolver($framework);
    }

    /**
     * Builds the navigation and writes the template properties into every pane fragment
     * (also those inside dropdowns). Dropdown fragments get PROPERTY_CSS_ID/NAV_CSS_ID.
     *
     * @param list<ContentElementReference> $fragments Nested fragments of the wrapper.
     */
    public function build(int $wrapperId, array $fragments, bool $fade): Navigation
    {
        $navigation = new Navigation();
        $usedIds    = [];
        $index      = 0;
        $active     = false;

        foreach ($fragments as $fragment) {
            $row = $this->visibleRow($fragment);
            if ($row === null) {
                continue;
            }

            if (($row['type'] ?? null) === self::TYPE_PANE) {
                $navigation->addItem(
                    $this->createPane($fragment, $row, $wrapperId, $index++, $usedIds, $active, $fade),
                );
            } elseif (($row['type'] ?? null) === self::TYPE_DROPDOWN) {
                $dropdown = $this->createDropdown($fragment, $row, $wrapperId, $index, $usedIds, $active, $fade);
                if ($dropdown !== null) {
                    $navigation->addItem($dropdown);
                }
            }
        }

        return $navigation;
    }

    /**
     * @param array<string, mixed> $row
     * @param list<string>         $usedIds
     */
    private function createDropdown(
        ContentElementReference $fragment,
        array $row,
        int $wrapperId,
        int &$index,
        array &$usedIds,
        bool &$active,
        bool $fade,
    ): Dropdown|null {
        $cssId = $this->cssId($row, $wrapperId, $index++, $usedIds);
        $items = [];

        foreach ($this->nestedFragments($fragment) as $child) {
            $childRow = $this->visibleRow($child);
            if ($childRow === null || ($childRow['type'] ?? null) !== self::TYPE_PANE) {
                continue;
            }

            $items[] = $this->createPane($child, $childRow, $wrapperId, $index++, $usedIds, $active, $fade);
        }

        if ($items === []) {
            return null;
        }

        $navCssId = $cssId . '-tab';
        $dropdown = new Dropdown($this->title($row), false, $cssId, $navCssId);

        foreach ($items as $item) {
            $dropdown->addItem($item);
        }

        $this->mergeProperties(
            $fragment,
            [self::PROPERTY_CSS_ID => $cssId, self::PROPERTY_NAV_CSS_ID => $navCssId],
        );

        return $dropdown;
    }

    /**
     * @param array<string, mixed> $row
     * @param list<string>         $usedIds
     */
    private function createPane(
        ContentElementReference $fragment,
        array $row,
        int $wrapperId,
        int $index,
        array &$usedIds,
        bool &$active,
        bool $fade,
    ): NavItem {
        $cssId    = $this->cssId($row, $wrapperId, $index, $usedIds);
        $navCssId = $cssId . '-tab';
        $isActive = ! $active && (bool) ($row['bs_tab_active'] ?? false);
        $active   = $active || $isActive;

        $this->mergeProperties(
            $fragment,
            [
                self::PROPERTY_CSS_ID     => $cssId,
                self::PROPERTY_NAV_CSS_ID => $navCssId,
                self::PROPERTY_ACTIVE     => $isActive,
                self::PROPERTY_FADE       => $fade,
            ],
        );

        return new NavItem($this->title($row), $isActive, $cssId, $navCssId);
    }

    /**
     * @param array<string, mixed> $row
     * @param list<string>         $usedIds
     */
    private function cssId(array $row, int $wrapperId, int $index, array &$usedIds): string
    {
        $values = StringUtil::deserialize($row['cssID'] ?? '', true);
        $cssId  = $values[0] ?? '';

        if (! is_string($cssId) || $cssId === '') {
            $cssId = StringUtil::standardize($this->title($row)) . '-' . $wrapperId;

            if (in_array($cssId, $usedIds, true)) {
                $cssId .= '-' . $index;
            }
        }

        $usedIds[] = $cssId;

        return $cssId;
    }

    /** @param array<string, mixed> $row */
    private function title(array $row): string
    {
        $title = $row['bs_tab_title'] ?? '';

        return is_string($title) ? $title : '';
    }

    /** @return array<string, mixed>|null */
    private function visibleRow(ContentElementReference $fragment): array|null
    {
        $model = $this->resolver->model($fragment);
        if ($model === null) {
            return null;
        }

        return $this->framework->getAdapter(Controller::class)->isVisibleElement($model) ? $model->row() : null;
    }

    /** @return list<ContentElementReference> */
    private function nestedFragments(ContentElementReference $fragment): array
    {
        $nested   = $fragment->attributes['nestedFragments'] ?? [];
        $children = [];

        foreach (is_array($nested) ? $nested : [] as $child) {
            if (! $child instanceof ContentElementReference) {
                continue;
            }

            $children[] = $child;
        }

        return $children;
    }

    /** @param array<string, mixed> $properties */
    private function mergeProperties(ContentElementReference $fragment, array $properties): void
    {
        $existing = $fragment->attributes['templateProperties'] ?? [];

        $fragment->attributes['templateProperties'] = [...(is_array($existing) ? $existing : []), ...$properties];
    }
}
