<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Tests\Migration;

use ContaoBootstrap\Tab\Migration\LegacyTabAreaCollector;
use ContaoBootstrap\Tab\Migration\TabWrapperMigration;

use function array_column;
use function serialize;

final class TabWrapperMigrationTest extends LegacyTabAreaTestCase
{
    public function testSkipsMismatchedArea(): void
    {
        $startId = $this->start([['', 'One'], ['', 'Two'], ['', 'Three']]);
        $this->text();
        $this->separator($startId);
        $this->text();
        $this->end($startId);

        $before    = $this->allRows();
        $collector = new LegacyTabAreaCollector($this->connection);
        $area      = $collector->forStart($startId);

        self::assertNotNull($area);
        self::assertFalse($area->isMigratable());

        $result = $this->migration()->run();

        self::assertTrue($result->isSuccessful());
        self::assertSame($before, $this->allRows());
        self::assertStringContainsString(
            'tab area ' . $startId . ' (tl_article/1) skipped: 3 tabs, 2 sections',
            $result->getMessage(),
        );
    }

    public function testShouldNotRunWhenOnlyUnmigratableAreasExist(): void
    {
        $startId = $this->start([['', 'One'], ['', 'Two']]);
        $this->text();
        $this->end($startId);

        self::assertFalse($this->migration()->shouldRun());
    }

    public function testShouldNotRunWithoutLegacyAreas(): void
    {
        $this->text();

        self::assertFalse($this->migration()->shouldRun());
    }

    public function testShouldNotRunWhenDisabled(): void
    {
        $startId = $this->start([['', 'One']]);
        $this->text();
        $this->end($startId);

        self::assertFalse($this->migration(false)->shouldRun());
        self::assertTrue($this->migration()->shouldRun());
    }

    public function testShouldNotRunWithoutNewColumns(): void
    {
        $startId = $this->start([['', 'One']]);
        $this->text();
        $this->end($startId);

        $this->connection->executeStatement('ALTER TABLE tl_content DROP COLUMN bs_tab_title');

        self::assertFalse($this->migration()->shouldRun());
    }

    public function testMigratesAreaWithDropdown(): void
    {
        $startId = $this->start(
            [['', 'Intro'], ['dropdown', 'More'], ['child', 'Details'], ['child', 'Contact']],
        );
        $intro   = $this->text();
        $sep1    = $this->separator($startId);
        $details = $this->text();
        $image   = $this->element('image');
        $sep2    = $this->separator($startId);
        $contact = $this->text();
        $endId   = $this->end($startId);
        $after   = $this->text();

        $migration = $this->migration();
        self::assertTrue($migration->shouldRun());

        $result = $migration->run();

        self::assertTrue($result->isSuccessful());
        self::assertFalse($migration->shouldRun());

        $wrapper = $this->row($startId);
        self::assertIsArray($wrapper);
        self::assertSame('bs_tab_wrapper', $wrapper['type']);
        self::assertSame('tl_article', $wrapper['ptable']);

        $children = $this->children($startId);
        self::assertSame(['bs_tab_pane', 'bs_tab_dropdown'], array_column($children, 'type'));
        self::assertSame(['Intro', 'More'], array_column($children, 'bs_tab_title'));
        self::assertSame([128, 256], array_map('intval', array_column($children, 'sorting')));

        $introPane = (int) $children[0]['id'];
        $dropdown  = (int) $children[1]['id'];

        $dropdownChildren = $this->children($dropdown);
        self::assertSame(['bs_tab_pane', 'bs_tab_pane'], array_column($dropdownChildren, 'type'));
        self::assertSame(['Details', 'Contact'], array_column($dropdownChildren, 'bs_tab_title'));
        self::assertSame([128, 256], array_map('intval', array_column($dropdownChildren, 'sorting')));

        self::assertSame([$intro], $this->childIds($introPane));
        self::assertSame([$details, $image], $this->childIds((int) $dropdownChildren[0]['id']));
        self::assertSame([$contact], $this->childIds((int) $dropdownChildren[1]['id']));
        self::assertSame(
            [128, 256],
            array_map('intval', array_column($this->children((int) $dropdownChildren[0]['id']), 'sorting')),
        );

        self::assertFalse($this->row($sep1));
        self::assertFalse($this->row($sep2));
        self::assertFalse($this->row($endId));

        self::assertSame([$startId, $after], $this->childIds(1, 'tl_article'));

        self::assertStringContainsString('1 tab area', $result->getMessage());
        self::assertStringContainsString('3 panes', $result->getMessage());
        self::assertStringContainsString('1 dropdown', $result->getMessage());
        self::assertStringContainsString('4 elements', $result->getMessage());
    }

    public function testKeepsLegacyIdsIncludingDuplicates(): void
    {
        $startId = $this->start([['', 'Info'], ['dropdown', 'More'], ['child', 'Info']]);
        $this->text();
        $this->separator($startId);
        $this->text();
        $this->end($startId);

        $this->migration()->run();

        $children = $this->children($startId);
        self::assertSame(serialize(['info-' . $startId, '']), $children[0]['cssID']);
        self::assertSame(serialize(['more-' . $startId, '']), $children[1]['cssID']);

        $dropdownChildren = $this->children((int) $children[1]['id']);
        self::assertSame(serialize(['info-' . $startId, '']), $dropdownChildren[0]['cssID']);
    }

    public function testCopiesActiveFlagAndCustomCssId(): void
    {
        $startId = $this->start([['', 'One', 'first-tab'], ['', 'Two', '', true]]);
        $this->text();
        $this->separator($startId);
        $this->text();
        $this->end($startId);

        $this->migration()->run();

        $children = $this->children($startId);
        self::assertSame(serialize(['first-tab', '']), $children[0]['cssID']);
        self::assertSame('', $children[0]['bs_tab_active']);
        self::assertSame(serialize(['two-' . $startId, '']), $children[1]['cssID']);
        self::assertSame('1', $children[1]['bs_tab_active']);
    }

    public function testClearsCustomTemplateAndReportsIt(): void
    {
        $startId = $this->start([['', 'One']], 5, 'tl_news', ['customTpl' => 'ce_bs_tab_start_custom']);
        $this->text(5, 'tl_news');
        $this->end($startId, 5, 'tl_news');

        $result = $this->migration()->run();

        $wrapper = $this->row($startId);
        self::assertIsArray($wrapper);
        self::assertSame('', $wrapper['customTpl']);
        self::assertStringContainsString(
            'start element ' . $startId . ' (tl_news/5): custom template ce_bs_tab_start_custom removed',
            $result->getMessage(),
        );
    }

    public function testReportsCustomTemplatesOfSeparatorsAndEnd(): void
    {
        $startId     = $this->start([['', 'One'], ['', 'Two']], 5, 'tl_news');
        $this->text(5, 'tl_news');
        $separatorId = $this->separator($startId, 5, 'tl_news', ['customTpl' => 'ce_bs_tab_separator_custom']);
        $this->text(5, 'tl_news');
        $endId = $this->end($startId, 5, 'tl_news', ['customTpl' => 'ce_bs_tab_end_custom']);

        $result = $this->migration()->run();

        self::assertFalse($this->row($separatorId));
        self::assertFalse($this->row($endId));
        self::assertStringContainsString(
            'separator element ' . $separatorId . ' (tl_news/5): custom template ce_bs_tab_separator_custom removed',
            $result->getMessage(),
        );
        self::assertStringContainsString(
            'end element ' . $endId . ' (tl_news/5): custom template ce_bs_tab_end_custom removed',
            $result->getMessage(),
        );
        self::assertStringNotContainsString('start element', $result->getMessage());
    }

    public function testSkipsAreaWithInvisibleSeparator(): void
    {
        $startId = $this->start([['', 'One'], ['', 'Two']]);
        $this->text();
        $this->separator($startId, data: ['invisible' => '1']);
        $this->text();
        $this->end($startId);

        $before    = $this->allRows();
        $migration = $this->migration();

        self::assertFalse($migration->shouldRun());

        $result = $migration->run();

        self::assertSame($before, $this->allRows());
        self::assertStringContainsString(
            'tab area ' . $startId . ' (tl_article/1) skipped: hidden, protected or scheduled tab elements, '
            . 'overlapping areas, ambiguous sorting or too long values',
            $result->getMessage(),
        );
        self::assertStringNotContainsString('2 tabs, 2 sections', $result->getMessage());
    }

    public function testSkipsEmptyDropdown(): void
    {
        $startId = $this->start([['', 'One'], ['dropdown', 'Empty'], ['', 'Two']]);
        $one     = $this->text();
        $this->separator($startId);
        $two = $this->text();
        $this->end($startId);

        $this->migration()->run();

        $children = $this->children($startId);
        self::assertSame(['bs_tab_pane', 'bs_tab_pane'], array_column($children, 'type'));
        self::assertSame(['One', 'Two'], array_column($children, 'bs_tab_title'));
        self::assertSame([$one], $this->childIds((int) $children[0]['id']));
        self::assertSame([$two], $this->childIds((int) $children[1]['id']));
    }

    public function testMigratesNestedLegacyAreas(): void
    {
        $outerId  = $this->start([['', 'Outer 1'], ['', 'Outer 2']]);
        $before   = $this->text();
        $innerId  = $this->start([['', 'Inner 1'], ['', 'Inner 2']]);
        $innerA   = $this->text();
        $innerSep = $this->separator($innerId);
        $innerB   = $this->text();
        $innerEnd = $this->end($innerId);
        $outerSep = $this->separator($outerId);
        $outerB   = $this->text();
        $outerEnd = $this->end($outerId);

        $migration = $this->migration();
        $result    = $migration->run();

        self::assertTrue($result->isSuccessful());
        self::assertFalse($migration->shouldRun());

        $outer = $this->row($outerId);
        $inner = $this->row($innerId);
        self::assertIsArray($outer);
        self::assertIsArray($inner);
        self::assertSame('bs_tab_wrapper', $outer['type']);
        self::assertSame('bs_tab_wrapper', $inner['type']);

        $outerPanes = $this->children($outerId);
        self::assertSame(['Outer 1', 'Outer 2'], array_column($outerPanes, 'bs_tab_title'));

        $outerPane1 = (int) $outerPanes[0]['id'];
        self::assertSame([$before, $innerId], $this->childIds($outerPane1));
        self::assertSame((string) $outerPane1, (string) $inner['pid']);
        self::assertSame('tl_content', $inner['ptable']);
        self::assertSame([$outerB], $this->childIds((int) $outerPanes[1]['id']));

        $innerPanes = $this->children($innerId);
        self::assertSame(['bs_tab_pane', 'bs_tab_pane'], array_column($innerPanes, 'type'));
        self::assertSame(['Inner 1', 'Inner 2'], array_column($innerPanes, 'bs_tab_title'));
        self::assertSame([$innerA], $this->childIds((int) $innerPanes[0]['id']));
        self::assertSame([$innerB], $this->childIds((int) $innerPanes[1]['id']));

        foreach ([$innerSep, $innerEnd, $outerSep, $outerEnd] as $deleted) {
            self::assertFalse($this->row($deleted));
        }

        self::assertSame([$outerId], $this->childIds(1, 'tl_article'));
        self::assertStringContainsString('2 tab areas', $result->getMessage());
    }

    private function migration(bool $enabled = true): TabWrapperMigration
    {
        return new TabWrapperMigration($this->connection, new LegacyTabAreaCollector($this->connection), $enabled);
    }
}
