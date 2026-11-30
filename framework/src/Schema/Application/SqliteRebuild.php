<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Database\Contracts\Database;
use AIC\Database\Contracts\QueryException;

use function implode;
use function str_replace;
use function strpos;
use function strrpos;
use function substr;

/**
 * Remakes a SQLite table with one more table constraint (#370), or with an
 * added identity as its INTEGER primary key and its old key as a unique
 * (#371), neither of which SQLite can add in place: a copy made from the table's own `CREATE TABLE` in
 * `sqlite_master` with the constraint before its last parenthesis, its
 * stored columns copied, the old table dropped, the copy renamed, and the
 * table's indexes and triggers made again. Foreign keys are checked at the
 * transaction's end, so the rows may be anywhere in between.
 */
final readonly class SqliteRebuild
{
    /**
     * @param Database $database The SQLite database, inside the migration's transaction.
     */
    public function __construct(
        private Database $database,
    ) {
    }

    /**
     * @param string $table  A table the migrations made.
     * @param string $clause A table constraint: a foreign key or a check.
     *
     * @throws QueryException When the table is not there, or a statement fails.
     */
    public function add(string $table, string $clause): void
    {
        $this->remake($table, $this->definitions($table) . ', ' . $clause . ')');
    }

    /**
     * @param string $table  A table the migrations made, with a primary key of its own.
     * @param string $column The identity column to add.
     *
     * @throws QueryException When the table is not there, or a statement fails.
     */
    public function identity(string $table, string $column): void
    {
        $definitions = str_replace('PRIMARY KEY (', 'UNIQUE (', substr($this->definitions($table), 1));
        $this->remake($table, '(' . $column . ' INTEGER PRIMARY KEY AUTOINCREMENT, ' . $definitions . ')');
    }

    /**
     * @param string $table      The table.
     * @param string $definition Its new column list and constraints, in parentheses.
     *
     * @throws QueryException When a statement fails.
     */
    private function remake(string $table, string $definition): void
    {
        $copy = $table . '__aic_rebuild';
        $columns = implode(', ', $this->column($table));
        $others = $this->others($table);
        $this->database->execute('PRAGMA defer_foreign_keys = ON', []);
        $this->database->execute('CREATE TABLE ' . $copy . ' ' . $definition, []);
        $this->database->execute('INSERT INTO ' . $copy . ' (' . $columns . ') SELECT ' . $columns . ' FROM ' . $table, []);
        $this->database->execute('DROP TABLE ' . $table, []);
        $this->database->execute('ALTER TABLE ' . $copy . ' RENAME TO ' . $table, []);

        foreach ($others as $other) {
            $this->database->execute($other, []);
        }
    }

    /**
     * @param string $table The table.
     *
     * @throws QueryException When it is not there, or its `CREATE TABLE` has no column list.
     *
     * @return string Its column list and constraints from `sqlite_master`, opened and not yet closed.
     */
    private function definitions(string $table): string
    {
        $create = $this->database->fetchOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?", [$table])->string('sql');
        $open = strpos($create, '(');
        $close = strrpos($create, ')');

        if ($open === false || $close === false) {
            throw new QueryException('The table ' . $table . ' has no column list to rebuild.');
        }

        return substr($create, $open, $close - $open);
    }

    /**
     * @param string $table The table.
     *
     * @throws QueryException When it cannot be read.
     *
     * @return list<string> Its stored columns, in order: a generated one is made again, never copied.
     */
    private function column(string $table): array
    {
        $columns = [];

        foreach ($this->database->fetchAll('SELECT name FROM pragma_table_xinfo(?) WHERE hidden = 0 ORDER BY cid', [$table]) as $row) {
            $columns[] = $row->string('name');
        }

        return $columns;
    }

    /**
     * @param string $table The table.
     *
     * @throws QueryException When they cannot be read.
     *
     * @return list<string> Its indexes' and triggers' `CREATE` statements, which dropping it drops.
     */
    private function others(string $table): array
    {
        $others = [];
        $sql = "SELECT sql FROM sqlite_master WHERE tbl_name = ? AND type IN ('index', 'trigger') AND sql IS NOT NULL";

        foreach ($this->database->fetchAll($sql, [$table]) as $row) {
            $others[] = $row->string('sql');
        }

        return $others;
    }
}
