<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Tests\Preview;

use ContaoBootstrap\Tab\Preview\TabHints;
use ContaoBootstrap\Tab\Preview\TabTreeSource;
use PHPUnit\Framework\TestCase;

final class TabHintsTest extends TestCase
{
    public function testNoHintsForValidTree(): void
    {
        $rows = [$this->pane(1), $this->dropdown(2, 'D', [$this->pane(3, true)]), $this->pane(4)];

        self::assertSame([], $this->hints($rows)->forElement(10));
    }

    public function testHintsEmptyDropdown(): void
    {
        $rows = [$this->pane(1), $this->dropdown(2, 'More', [$this->pane(3, false, false)]), $this->dropdown(5, 'Nada', [])];

        self::assertSame(
            [
                ['key' => 'MSC.bs_tab_hint_empty_dropdown', 'args' => ['More']],
                ['key' => 'MSC.bs_tab_hint_empty_dropdown', 'args' => ['Nada']],
            ],
            $this->hints($rows)->forElement(10),
        );
    }

    public function testEmptyDropdownHintDecodesTitle(): void
    {
        $rows = [$this->dropdown(2, 'Preise &#40;netto&#41;', [])];

        self::assertSame(
            [['key' => 'MSC.bs_tab_hint_empty_dropdown', 'args' => ['Preise (netto)']]],
            $this->hints($rows)->forElement(10),
        );
    }

    public function testHiddenDropdownYieldsNoEmptyHint(): void
    {
        $rows = [$this->pane(1), $this->dropdown(2, 'More', [], false)];

        self::assertSame([], $this->hints($rows)->forElement(10));
    }

    public function testHintsMultipleStart(): void
    {
        $rows = [$this->pane(1, true), $this->dropdown(2, 'D', [$this->pane(3, true)])];

        self::assertSame(
            [['key' => 'MSC.bs_tab_hint_multiple_start', 'args' => []]],
            $this->hints($rows)->forElement(10),
        );
    }

    public function testHintsStartInHiddenDropdown(): void
    {
        $rows = [$this->pane(1), $this->dropdown(2, 'D', [$this->pane(3, true)], false)];

        self::assertSame(
            [['key' => 'MSC.bs_tab_hint_start_in_hidden_dropdown', 'args' => []]],
            $this->hints($rows)->forElement(10),
        );
    }

    public function testStartInHiddenDropdownDoesNotCountAsMultipleStart(): void
    {
        $rows = [$this->pane(1, true), $this->dropdown(2, 'D', [$this->pane(3, true)], false)];

        self::assertSame(
            [['key' => 'MSC.bs_tab_hint_start_in_hidden_dropdown', 'args' => []]],
            $this->hints($rows)->forElement(10),
        );
    }

    public function testDropdownHintForOwnElement(): void
    {
        $source = $this->createStub(TabTreeSource::class);
        $source->method('children')->willReturn([$this->pane(3, false, false)]);

        self::assertSame(
            [['key' => 'MSC.bs_tab_hint_empty_dropdown', 'args' => ['Mine']]],
            (new TabHints($source))->forDropdown(2, 'Mine'),
        );
    }

    /** @param list<array{id: int, type: string, title: string, published: bool, start: bool, children: list<mixed>}> $rows */
    private function hints(array $rows): TabHints
    {
        $source = $this->createStub(TabTreeSource::class);
        $source->method('children')->willReturnCallback(
            static fn (int $parentId): array => $parentId === 10 ? $rows : [],
        );

        return new TabHints($source);
    }

    /** @return array<string, mixed> */
    private function pane(int $id, bool $start = false, bool $published = true): array
    {
        return [
            'id'        => $id,
            'type'      => 'bs_tab_pane',
            'title'     => 'Pane ' . $id,
            'published' => $published,
            'start'     => $start,
            'children'  => [],
        ];
    }

    /**
     * @param list<array<string, mixed>> $panes
     *
     * @return array<string, mixed>
     */
    private function dropdown(int $id, string $title, array $panes, bool $published = true): array
    {
        return [
            'id'        => $id,
            'type'      => 'bs_tab_dropdown',
            'title'     => $title,
            'published' => $published,
            'start'     => false,
            'children'  => $panes,
        ];
    }
}
