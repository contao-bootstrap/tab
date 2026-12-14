<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Tests\Preview;

use Contao\ContentModel;
use Contao\CoreBundle\Fragment\Reference\ContentElementReference;
use Contao\CoreBundle\Framework\ContaoFramework;
use ContaoBootstrap\Tab\Preview\TabSchemaBuilder;
use PHPUnit\Framework\TestCase;

final class TabSchemaBuilderTest extends TestCase
{
    public function testShowsStartPane(): void
    {
        $schema = $this->build([$this->pane(1, 'A'), $this->pane(2, 'B', true)]);

        self::assertSame(2, $schema['shownId']);
        self::assertSame(['B'], $schema['path']);
        self::assertFalse($schema['entries'][0]['start']);
        self::assertTrue($schema['entries'][1]['start']);
    }

    public function testDecodesInputEncodedTitles(): void
    {
        $schema = $this->build(
            [$this->dropdown(2, 'A &amp; B', [$this->pane(3, 'Preise &#40;netto&#41;', true)])],
        );

        self::assertSame('A & B', $schema['entries'][0]['title']);
        self::assertSame('Preise (netto)', $schema['entries'][0]['children'][0]['title']);
        self::assertSame(['A & B', 'Preise (netto)'], $schema['path']);
    }

    public function testFallsBackToFirstPane(): void
    {
        $schema = $this->build([$this->pane(1, 'A'), $this->pane(2, 'B')]);

        self::assertSame(1, $schema['shownId']);
        self::assertSame(['A'], $schema['path']);
        self::assertFalse($schema['entries'][0]['start']);
    }

    public function testStartInsideDropdownYieldsPath(): void
    {
        $schema = $this->build(
            [$this->pane(1, 'A'), $this->dropdown(2, 'D', [$this->pane(3, 'W'), $this->pane(4, 'X', true)])],
        );

        self::assertSame(4, $schema['shownId']);
        self::assertSame(['D', 'X'], $schema['path']);
        self::assertSame('dropdown', $schema['entries'][1]['kind']);
        self::assertTrue($schema['entries'][1]['start']);
        self::assertCount(2, $schema['entries'][1]['children']);
        self::assertTrue($schema['entries'][1]['children'][1]['start']);
    }

    public function testFirstPaneInsideDropdownIsShownWithoutStart(): void
    {
        $schema = $this->build([$this->dropdown(2, 'D', [$this->pane(3, 'W')]), $this->pane(1, 'A')]);

        self::assertSame(3, $schema['shownId']);
        self::assertSame(['D', 'W'], $schema['path']);
        self::assertFalse($schema['entries'][0]['start']);
    }

    public function testOnlyFirstStartIsMarked(): void
    {
        $schema = $this->build([$this->pane(1, 'A', true), $this->pane(2, 'B', true)]);

        self::assertSame(1, $schema['shownId']);
        self::assertTrue($schema['entries'][0]['start']);
        self::assertFalse($schema['entries'][1]['start']);
    }

    public function testEntriesCarryChildren(): void
    {
        $children = [$this->element(10, 'text'), $this->element(11, 'text')];
        $schema   = $this->build([$this->pane(1, 'A', false, $children)]);

        self::assertCount(2, $schema['entries'][0]['fragments']);
        self::assertSame($children, $schema['entries'][0]['fragments']);
    }

    public function testEmptyWithoutPanes(): void
    {
        $schema = $this->build([$this->dropdown(2, 'D', []), $this->element(5, 'text')]);

        self::assertNull($schema['shownId']);
        self::assertSame([], $schema['path']);
        self::assertCount(1, $schema['entries']);
    }

    /**
     * @param list<ContentElementReference> $fragments
     *
     * @return array{entries: list<array<string, mixed>>, shownId: int|null, path: list<string>}
     */
    private function build(array $fragments): array
    {
        return (new TabSchemaBuilder($this->createStub(ContaoFramework::class)))->build($fragments);
    }

    /** @param list<ContentElementReference> $children */
    private function pane(int $id, string $title, bool $start = false, array $children = []): ContentElementReference
    {
        $fragment = $this->element($id, 'bs_tab_pane', ['bs_tab_title' => $title, 'bs_tab_active' => $start ? '1' : '']);
        $fragment->setNestedFragments($children);

        return $fragment;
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

        return new ContentElementReference($model, 'main', [], true);
    }
}
