<?php

declare(strict_types=1);

namespace ContaoBootstrap\Tab\Tests\Migration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;

use function array_column;
use function array_map;
use function serialize;

abstract class LegacyTabAreaTestCase extends TestCase
{
    protected Connection $connection;

    private int $sorting = 0;

    protected function setUp(): void
    {
        $this->connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $this->connection->executeStatement(
            <<<'SQL'
CREATE TABLE tl_content (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    pid INTEGER NOT NULL DEFAULT 0,
    ptable VARCHAR(64) NOT NULL DEFAULT '',
    sorting INTEGER NOT NULL DEFAULT 0,
    tstamp INTEGER NOT NULL DEFAULT 0,
    type VARCHAR(64) NOT NULL DEFAULT '',
    bs_tabs BLOB NULL,
    bs_tab_parent INTEGER NOT NULL DEFAULT 0,
    bs_tab_title VARCHAR(255) NOT NULL DEFAULT '',
    bs_tab_active CHAR(1) NOT NULL DEFAULT '',
    cssID VARCHAR(255) NOT NULL DEFAULT '',
    customTpl VARCHAR(64) NOT NULL DEFAULT '',
    invisible CHAR(1) NOT NULL DEFAULT '',
    start VARCHAR(10) NOT NULL DEFAULT '',
    stop VARCHAR(10) NOT NULL DEFAULT '',
    protected CHAR(1) NOT NULL DEFAULT '',
    guests CHAR(1) NOT NULL DEFAULT ''
)
SQL,
        );
    }

    /**
     * @param list<array{0: string, 1: string, 2?: string, 3?: bool}> $tabs List of [type, title, cssId, active].
     * @param array<string, mixed>                                     $data
     */
    protected function start(array $tabs, int $pid = 1, string $ptable = 'tl_article', array $data = []): int
    {
        $definition = array_map(
            static fn (array $tab): array => [
                'type'   => $tab[0],
                'title'  => $tab[1],
                'cssId'  => $tab[2] ?? '',
                'active' => ($tab[3] ?? false) ? '1' : '',
            ],
            $tabs,
        );

        return $this->element('bs_tab_start', $pid, $ptable, ['bs_tabs' => serialize($definition), ...$data]);
    }

    /** @param array<string, mixed> $data */
    protected function separator(int $startId, int $pid = 1, string $ptable = 'tl_article', array $data = []): int
    {
        return $this->element('bs_tab_separator', $pid, $ptable, ['bs_tab_parent' => $startId, ...$data]);
    }

    /** @param array<string, mixed> $data */
    protected function end(int $startId, int $pid = 1, string $ptable = 'tl_article', array $data = []): int
    {
        return $this->element('bs_tab_end', $pid, $ptable, ['bs_tab_parent' => $startId, ...$data]);
    }

    protected function text(int $pid = 1, string $ptable = 'tl_article'): int
    {
        return $this->element('text', $pid, $ptable);
    }

    /** @param array<string, mixed> $data */
    protected function element(string $type, int $pid = 1, string $ptable = 'tl_article', array $data = []): int
    {
        $this->sorting += 128;

        $this->connection->insert(
            'tl_content',
            ['type' => $type, 'pid' => $pid, 'ptable' => $ptable, 'sorting' => $this->sorting, ...$data],
        );

        return (int) $this->connection->lastInsertId();
    }

    /** @return array<string, mixed>|false */
    protected function row(int $id): array|false
    {
        return $this->connection->fetchAssociative('SELECT * FROM tl_content WHERE id = :id', ['id' => $id]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function children(int $pid, string $ptable = 'tl_content'): array
    {
        return $this->connection->fetchAllAssociative(
            'SELECT * FROM tl_content WHERE pid = :pid AND ptable = :ptable ORDER BY sorting',
            ['pid' => $pid, 'ptable' => $ptable],
        );
    }

    /** @return list<int> */
    protected function childIds(int $pid, string $ptable = 'tl_content'): array
    {
        return array_map('intval', array_column($this->children($pid, $ptable), 'id'));
    }

    /** @return list<array<string, mixed>> */
    protected function allRows(): array
    {
        return $this->connection->fetchAllAssociative('SELECT * FROM tl_content ORDER BY id');
    }
}
