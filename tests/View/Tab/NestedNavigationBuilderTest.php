<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Tests\View\Tab;

use Contao\ContentModel;
use Contao\Controller;
use Contao\CoreBundle\Fragment\Reference\ContentElementReference;
use Contao\CoreBundle\Framework\Adapter;
use Contao\CoreBundle\Framework\ContaoFramework;
use ContaoBootstrap\Tab\View\Tab\Item\Dropdown;
use ContaoBootstrap\Tab\View\Tab\Navigation;
use ContaoBootstrap\Tab\View\Tab\NestedNavigationBuilder;
use PHPUnit\Framework\TestCase;

use function array_map;
use function in_array;
use function serialize;

final class NestedNavigationBuilderTest extends TestCase
{
    /** @var list<int> */
    private array $hidden = [];

    public function testBuildsItemsAndDropdowns(): void
    {
        $fragments = [
            $this->pane(1, 'One'),
            $this->dropdown(2, 'More', [$this->pane(3, 'Two'), $this->pane(4, 'Three')]),
            $this->pane(5, 'Four'),
        ];

        $items = $this->build($fragments)->items();

        self::assertCount(3, $items);
        self::assertInstanceOf(Dropdown::class, $items[1]);
        self::assertCount(2, $items[1]->items());
        self::assertSame('more-7', $items[1]->cssId());
        self::assertSame('more-7-tab', $items[1]->navCssId());
        self::assertSame('more-7', $fragments[1]->attributes['templateProperties'][NestedNavigationBuilder::PROPERTY_CSS_ID]);
    }

    public function testUsesCssIdOfElement(): void
    {
        $fragments = [$this->pane(1, 'One', ['cssID' => serialize(['mein-tab', ''])])];

        $item = $this->build($fragments)->items()[0];

        self::assertSame('mein-tab', $item->cssId());
        self::assertSame('mein-tab-tab', $item->navCssId());
    }

    public function testSuffixesDuplicateIds(): void
    {
        $items = $this->build([$this->pane(1, 'Info'), $this->pane(2, 'Info')])->items();

        self::assertSame('info-7', $items[0]->cssId());
        self::assertSame('info-7-1', $items[1]->cssId());
    }

    public function testFirstActivePaneWins(): void
    {
        $fragments = [
            $this->pane(1, 'One', ['bs_tab_active' => '1']),
            $this->pane(2, 'Two', ['bs_tab_active' => '1']),
        ];

        $items = $this->build($fragments)->items();

        self::assertTrue($items[0]->active());
        self::assertFalse($items[1]->active());
        self::assertTrue($fragments[0]->attributes['templateProperties'][NestedNavigationBuilder::PROPERTY_ACTIVE]);
        self::assertFalse($fragments[1]->attributes['templateProperties'][NestedNavigationBuilder::PROPERTY_ACTIVE]);
    }

    public function testNoActivePaneMeansNoneActive(): void
    {
        $items = $this->build([$this->pane(1, 'One'), $this->pane(2, 'Two')])->items();

        self::assertFalse($items[0]->active());
        self::assertFalse($items[1]->active());
    }

    public function testDropdownActiveWhenChildActive(): void
    {
        $items = $this->build(
            [
                $this->pane(1, 'One'),
                $this->dropdown(2, 'More', [$this->pane(3, 'Two', ['bs_tab_active' => '1'])]),
            ],
        )->items();

        self::assertFalse($items[0]->active());
        self::assertTrue($items[1]->active());
    }

    public function testSkipsInvisibleElements(): void
    {
        $this->hidden = [2];
        $fragments    = [$this->pane(1, 'One'), $this->pane(2, 'Two'), $this->pane(3, 'Three')];

        $items = $this->build($fragments)->items();

        self::assertCount(2, $items);
        self::assertSame(['one-7', 'three-7'], array_map(static fn ($item) => $item->cssId(), $items));
        self::assertArrayNotHasKey(
            NestedNavigationBuilder::PROPERTY_CSS_ID,
            $fragments[1]->attributes['templateProperties'],
        );
    }

    public function testDropsDropdownWithoutVisiblePanes(): void
    {
        $this->hidden = [3];
        $items        = $this->build([$this->dropdown(2, 'More', [$this->pane(3, 'Two')]), $this->pane(4, 'Four')])->items();

        self::assertCount(1, $items);
        self::assertSame('Four', $items[0]->title());
    }

    public function testIgnoresOtherTypes(): void
    {
        $items = $this->build([$this->element(1, 'text'), $this->pane(2, 'Two')])->items();

        self::assertCount(1, $items);
    }

    public function testWritesFadeIntoPaneProperties(): void
    {
        $inner     = $this->pane(3, 'Two');
        $fragments = [$this->pane(1, 'One'), $this->dropdown(2, 'More', [$inner])];

        $this->build($fragments, true);

        self::assertTrue($fragments[0]->attributes['templateProperties'][NestedNavigationBuilder::PROPERTY_FADE]);
        self::assertTrue($inner->attributes['templateProperties'][NestedNavigationBuilder::PROPERTY_FADE]);
    }

    public function testKeepsExistingTemplateProperties(): void
    {
        $fragment = $this->pane(1, 'One');
        $fragment->attributes['templateProperties'] = ['foo' => 'bar'];

        $this->build([$fragment]);

        self::assertSame('bar', $fragment->attributes['templateProperties']['foo']);
        self::assertSame('one-7', $fragment->attributes['templateProperties'][NestedNavigationBuilder::PROPERTY_CSS_ID]);
    }

    /** @param list<ContentElementReference> $fragments */
    private function build(array $fragments, bool $fade = false): Navigation
    {
        $controller = $this->createStub(Adapter::class);
        $controller->method('__call')->willReturnCallback(
            fn (string $name, array $args): bool => ! in_array($args[0]->id, $this->hidden, true),
        );

        $framework = $this->createStub(ContaoFramework::class);
        $framework->method('getAdapter')->willReturnCallback(
            static fn (string $class): Adapter => $class === Controller::class ? $controller : self::fail('Unexpected adapter'),
        );

        return (new NestedNavigationBuilder($framework))->build(7, $fragments, $fade);
    }

    /** @param array<string, mixed> $row */
    private function pane(int $id, string $title, array $row = []): ContentElementReference
    {
        return $this->element($id, 'bs_tab_pane', ['bs_tab_title' => $title] + $row);
    }

    /** @param list<ContentElementReference> $panes */
    private function dropdown(int $id, string $title, array $panes): ContentElementReference
    {
        $fragment = $this->element($id, 'bs_tab_dropdown', ['bs_tab_title' => $title]);
        $fragment->setNestedFragments($panes);

        return $fragment;
    }

    /** @param array<string, mixed> $row */
    private function element(int $id, string $type, array $row = []): ContentElementReference
    {
        $row   = ['id' => $id, 'type' => $type] + $row;
        $model = $this->createStub(ContentModel::class);
        $model->method('row')->willReturn($row);
        $model->method('__get')->willReturnCallback(static fn (string $key): mixed => $row[$key] ?? null);

        return new ContentElementReference($model, 'main', [], true);
    }
}
