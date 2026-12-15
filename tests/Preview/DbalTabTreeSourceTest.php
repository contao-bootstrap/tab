<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Tests\Preview;

use ContaoBootstrap\Tab\Preview\DbalTabTreeSource;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;

use function array_map;
use function time;

final class DbalTabTreeSourceTest extends TestCase
{
    public function testReadsTreeUpToDropdownLevel(): void
    {
        $source = $this->source(
            [
                1 => [$this->row(2, 'bs_tab_dropdown', 'Drop'), $this->row(3, 'bs_tab_pane', 'Three', ['bs_tab_active' => '1'])],
                2 => [$this->row(4, 'bs_tab_pane', 'Four')],
            ],
        );

        $rows = $source->children(1);

        self::assertCount(2, $rows);
        self::assertSame('Drop', $rows[0]['title']);
        self::assertSame([4], [$rows[0]['children'][0]['id']]);
        self::assertSame([], $rows[0]['children'][0]['children']);
        self::assertTrue($rows[1]['start']);
        self::assertSame([], $rows[1]['children']);
    }

    public function testPublishedUsesInvisibleStartAndStop(): void
    {
        $now    = time();
        $source = $this->source(
            [
                1 => [
                    $this->row(2, 'bs_tab_pane', 'Empty values', ['start' => '', 'stop' => '0']),
                    $this->row(3, 'bs_tab_pane', 'Invisible', ['invisible' => '1']),
                    $this->row(4, 'bs_tab_pane', 'Not yet', ['start' => (string) ($now + 3600)]),
                    $this->row(5, 'bs_tab_pane', 'Expired', ['stop' => (string) ($now - 3600)]),
                    $this->row(6, 'bs_tab_pane', 'In range', ['start' => (string) ($now - 3600), 'stop' => (string) ($now + 3600)]),
                ],
            ],
        );

        self::assertSame(
            [true, false, false, false, true],
            array_map(static fn (array $row): bool => $row['published'], $source->children(1)),
        );
    }

    /** @param array<int, list<array<string, mixed>>> $rowsByParent */
    private function source(array $rowsByParent): DbalTabTreeSource
    {
        $connection = $this->createStub(Connection::class);
        $connection->method('fetchAllAssociative')->willReturnCallback(
            static fn (string $sql, array $params): array => $rowsByParent[$params['pid']] ?? [],
        );

        return new DbalTabTreeSource($connection);
    }

    /**
     * @param array<string, mixed> $extra
     *
     * @return array<string, mixed>
     */
    private function row(int $id, string $type, string $title, array $extra = []): array
    {
        return $extra + [
            'id'            => $id,
            'type'          => $type,
            'bs_tab_title'  => $title,
            'bs_tab_active' => '',
            'invisible'     => '',
            'start'         => '',
            'stop'          => '',
        ];
    }
}
