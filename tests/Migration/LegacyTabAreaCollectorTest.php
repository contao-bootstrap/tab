<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Tests\Migration;

use ContaoBootstrap\Tab\Migration\LegacyTabArea;
use ContaoBootstrap\Tab\Migration\LegacyTabAreaCollector;
use PHPUnit\Framework\Attributes\DataProvider;

use function str_repeat;

final class LegacyTabAreaCollectorTest extends LegacyTabAreaTestCase
{
    public function testCollectsSectionsBetweenSeparators(): void
    {
        $startId     = $this->start([['', 'One'], ['', 'Two']], data: ['customTpl' => 'ce_bs_tab_start_custom']);
        $first       = $this->text();
        $separatorId = $this->separator($startId);
        $second      = $this->text();
        $third       = $this->text();
        $endId       = $this->end($startId);
        $this->text();

        $areas = (new LegacyTabAreaCollector($this->connection))->collect();

        self::assertCount(1, $areas);
        $area = $areas[0];

        self::assertSame($startId, $area->startId);
        self::assertSame(1, $area->pid);
        self::assertSame('tl_article', $area->ptable);
        self::assertSame([[$first], [$second, $third]], $area->sections);
        self::assertSame([$separatorId], $area->separatorIds);
        self::assertSame($endId, $area->endId);
        self::assertSame('ce_bs_tab_start_custom', $area->customTpl);
        self::assertTrue($area->isMigratable());
    }

    public function testLeafCountIncludesDropdownChildren(): void
    {
        $startId = $this->start([['', 'Tab'], ['dropdown', 'More'], ['child', 'A'], ['child', 'B']]);
        $this->end($startId);

        $area = (new LegacyTabAreaCollector($this->connection))->forStart($startId);

        self::assertInstanceOf(LegacyTabArea::class, $area);
        self::assertSame(3, $area->leafCount());
        self::assertCount(1, $area->sections);
        self::assertFalse($area->isMigratable());
    }

    public function testForStartReturnsNullForOtherElements(): void
    {
        $textId = $this->text();

        self::assertNull((new LegacyTabAreaCollector($this->connection))->forStart($textId));
        self::assertNull((new LegacyTabAreaCollector($this->connection))->forStart(999));
    }

    public function testAreaWithoutEndIsNotMigratable(): void
    {
        $startId = $this->start([['', 'One']]);
        $this->text();

        $area = (new LegacyTabAreaCollector($this->connection))->forStart($startId);

        self::assertInstanceOf(LegacyTabArea::class, $area);
        self::assertNull($area->endId);
        self::assertFalse($area->isMigratable());
    }

    public function testIgnoresElementsOfOtherParents(): void
    {
        $startId = $this->start([['', 'One']]);
        $first   = $this->text();
        $this->end($startId);
        $this->text(2);
        $this->text(1, 'tl_news');

        $area = (new LegacyTabAreaCollector($this->connection))->forStart($startId);

        self::assertInstanceOf(LegacyTabArea::class, $area);
        self::assertSame([[$first]], $area->sections);
        self::assertTrue($area->isMigratable());
    }

    public function testNestedAreaIsContentOfOuterSection(): void
    {
        $outerId  = $this->start([['', 'Outer 1'], ['', 'Outer 2']]);
        $innerId  = $this->start([['', 'Inner 1'], ['', 'Inner 2']]);
        $innerA   = $this->text();
        $innerSep = $this->separator($innerId);
        $innerB   = $this->text();
        $innerEnd = $this->end($innerId);
        $this->separator($outerId);
        $outerB = $this->text();
        $this->end($outerId);

        $collector = new LegacyTabAreaCollector($this->connection);
        $outer     = $collector->forStart($outerId);
        $inner     = $collector->forStart($innerId);

        self::assertInstanceOf(LegacyTabArea::class, $outer);
        self::assertInstanceOf(LegacyTabArea::class, $inner);
        self::assertSame([[$innerId, $innerA, $innerSep, $innerB, $innerEnd], [$outerB]], $outer->sections);
        self::assertSame([[$innerA], [$innerB]], $inner->sections);
        self::assertTrue($outer->isMigratable());
        self::assertTrue($inner->isMigratable());
    }

    public function testOverlappingAreasAreNotMigratable(): void
    {
        $outerId = $this->start([['', 'Outer 1'], ['', 'Outer 2']]);
        $innerId = $this->start([['', 'Inner 1']]);
        $this->text();
        $this->separator($outerId);
        $this->end($innerId);
        $this->text();
        $this->end($outerId);

        $area = (new LegacyTabAreaCollector($this->connection))->forStart($outerId);

        self::assertInstanceOf(LegacyTabArea::class, $area);
        self::assertSame(2, $area->leafCount());
        self::assertCount(2, $area->sections);
        self::assertFalse($area->isMigratable());
    }

    public function testStraySeparatorMakesAreaNotMigratable(): void
    {
        $startId = $this->start([['', 'One']]);
        $this->text();
        $this->end($startId);
        $this->separator($startId);

        $area = (new LegacyTabAreaCollector($this->connection))->forStart($startId);

        self::assertInstanceOf(LegacyTabArea::class, $area);
        self::assertSame(1, $area->leafCount());
        self::assertCount(1, $area->sections);
        self::assertFalse($area->isMigratable());
    }

    public function testAmbiguousSortingMakesAreaNotMigratable(): void
    {
        $startId     = $this->start([['', 'One'], ['', 'Two']]);
        $separatorId = $this->separator($startId);
        $this->end($startId);
        $this->connection->insert(
            'tl_content',
            ['type' => 'text', 'pid' => 1, 'ptable' => 'tl_article', 'sorting' => $this->row($separatorId)['sorting']],
        );

        $area = (new LegacyTabAreaCollector($this->connection))->forStart($startId);

        self::assertInstanceOf(LegacyTabArea::class, $area);
        self::assertFalse($area->isMigratable());
    }

    public function testTooLongTitleMakesAreaNotMigratable(): void
    {
        $startId = $this->start([['', str_repeat('a', 256)]]);
        $this->end($startId);

        $area = (new LegacyTabAreaCollector($this->connection))->forStart($startId);

        self::assertInstanceOf(LegacyTabArea::class, $area);
        self::assertSame(1, $area->leafCount());
        self::assertFalse($area->isMigratable());
    }

    /**
     * @return iterable<string, array{0: 'start'|'separator'|'end', 1: array<string, string>}>
     */
    public static function hiddenElements(): iterable
    {
        yield 'invisible start' => ['start', ['invisible' => '1']];
        yield 'protected start' => ['start', ['protected' => '1']];
        yield 'invisible separator' => ['separator', ['invisible' => '1']];
        yield 'scheduled separator (start)' => ['separator', ['start' => '1700000000']];
        yield 'scheduled separator (stop)' => ['separator', ['stop' => '1700000000']];
        yield 'guests separator' => ['separator', ['guests' => '1']];
        yield 'protected end' => ['end', ['protected' => '1']];
        yield 'scheduled end' => ['end', ['stop' => '1700000000']];
    }

    /** @param array<string, string> $data */
    #[DataProvider('hiddenElements')]
    public function testHiddenTabElementMakesAreaNotMigratable(string $element, array $data): void
    {
        $startId = $this->start([['', 'One'], ['', 'Two']], data: $element === 'start' ? $data : []);
        $this->text();
        $this->separator($startId, data: $element === 'separator' ? $data : []);
        $this->text();
        $this->end($startId, data: $element === 'end' ? $data : []);

        $area = (new LegacyTabAreaCollector($this->connection))->forStart($startId);

        self::assertInstanceOf(LegacyTabArea::class, $area);
        self::assertSame(2, $area->leafCount());
        self::assertCount(2, $area->sections);
        self::assertFalse($area->isMigratable());
    }

    public function testZeroScheduleValuesAreTreatedAsEmpty(): void
    {
        $startId = $this->start([['', 'One'], ['', 'Two']], data: ['start' => '0', 'stop' => '0']);
        $this->text();
        $this->separator($startId, data: ['start' => '0', 'stop' => '0']);
        $this->text();
        $this->end($startId, data: ['start' => '0', 'stop' => '0']);

        $area = (new LegacyTabAreaCollector($this->connection))->forStart($startId);

        self::assertInstanceOf(LegacyTabArea::class, $area);
        self::assertTrue($area->wellFormed);
        self::assertTrue($area->isMigratable());
    }

    public function testHiddenContentElementsDoNotPreventMigration(): void
    {
        $startId = $this->start([['', 'One']]);
        $this->element('text', data: ['invisible' => '1', 'protected' => '1', 'start' => '1700000000']);
        $this->end($startId);

        $area = (new LegacyTabAreaCollector($this->connection))->forStart($startId);

        self::assertInstanceOf(LegacyTabArea::class, $area);
        self::assertTrue($area->isMigratable());
    }
}
