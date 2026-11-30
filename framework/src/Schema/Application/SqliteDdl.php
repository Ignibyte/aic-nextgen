<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Schema\Domain\Alteration;
use AIC\Schema\Domain\Constraints;
use AIC\Schema\Domain\Ddl;
use AIC\Schema\Domain\Identifier;
use AIC\Schema\Domain\Table;
use AIC\Schema\Domain\TableGuard;
use AIC\Schema\Domain\View;
use InvalidArgumentException;
use Override;

use function array_merge;
use function implode;
use function in_array;

/**
 * SQLite DDL for the schema AST (#370): column definitions through `ColumnDdl`
 * and `SqliteTypeNames`, constraints and B-tree indexes through `ClauseDdl`
 * and `IndexDdl`, guards as triggers through `SqliteGuardDdl`. SQLite has no
 * extensions and no unlogged tables, so it writes none; it has only B-tree
 * indexes, so a Hash or BRIN index is a B-tree and a GIN, GiST, trigram or
 * JSON-path one is left out; a nulls-equal unique is a unique index over
 * `ifnull()`. It alters a
 * table in place by adding columns and indexes; an added foreign key or check
 * rebuilds the table (`SqliteRebuild`), and a type change keeps the column's
 * TEXT or INTEGER storage and copies its `using` only where the table holds
 * rows.
 */
final readonly class SqliteDdl implements Ddl
{
    /**
     * @param Identifier $identifier An extension's name.
     *
     * @throws InvalidArgumentException When it is one SQLite cannot stand in for.
     *
     * @return list<string> None: AIC needs neither of the two extensions it names on SQLite, pgcrypto (passwords hash
     *                      in PHP) and pg_trgm (similarity is refused there).
     */
    #[Override]
    public function createExtension(Identifier $identifier): array
    {
        if (!in_array($identifier->value, ['pgcrypto', 'pg_trgm'], true)) {
            throw new InvalidArgumentException('SQLite has no extension ' . $identifier->value . '.');
        }

        return [];
    }

    /**
     * @param View $view A view to create, or to drop when it has no SELECT (#358).
     *
     * @return list<string> Its `DROP VIEW IF EXISTS`, then for a SELECT its `CREATE VIEW`: SQLite replaces none.
     */
    #[Override]
    public function view(View $view): array
    {
        $drop = 'DROP VIEW IF EXISTS ' . $view->identifier->value;

        return $view->select === null
            ? [$drop]
            : [$drop, 'CREATE VIEW ' . $view->identifier->value . ' AS ' . $view->select];
    }

    /**
     * @param Table $table A table.
     *
     * @throws InvalidArgumentException When a check's name would be too long.
     *
     * @return string Its `CREATE TABLE`, with its primary key, unique constraints, foreign keys and checks.
     */
    #[Override]
    public function createTable(Table $table): string
    {
        $sqliteColumns = new SqliteColumns();
        $definitions = $sqliteColumns->definitions($table);

        if ($table->primaryKey !== [] && $sqliteColumns->identityKey($table) === '') {
            $definitions[] = 'PRIMARY KEY (' . implode(', ', $table->primaryKey) . ')';
        }

        $constraints = $table->constraints;
        $uniques = (new SqliteIndexDdl())->uniquesWhere($constraints, false);
        $clauses = new Constraints($uniques, [], $constraints->foreignKeys, $constraints->checks, [], []);
        $definitions = array_merge($definitions, (new ClauseDdl())->clauses($table->name, $clauses));

        return 'CREATE TABLE ' . $table->name->value . ' (' . implode(', ', $definitions) . ')';
    }

    /**
     * @param Table $table A table.
     *
     * @throws InvalidArgumentException When an index name would be too long.
     *
     * @return list<string> A `CREATE INDEX` for each index SQLite has a use for.
     */
    #[Override]
    public function createIndexes(Table $table): array
    {
        $sqliteIndexDdl = new SqliteIndexDdl();

        return array_merge(
            $sqliteIndexDdl->uniques($table->name, $sqliteIndexDdl->uniquesWhere($table->constraints, true)),
            $sqliteIndexDdl->indexes($table->name, $table->constraints),
        );
    }

    /**
     * @param TableGuard $tableGuard A guard on a table (#310).
     *
     * @throws InvalidArgumentException When a trigger name would be too long.
     *
     * @return list<string> Its triggers.
     */
    #[Override]
    public function createGuard(TableGuard $tableGuard): array
    {
        return (new Guards())->statements(new SqliteGuardDdl(), $tableGuard);
    }

    /**
     * @param Alteration $alteration Changes to an existing table.
     *
     * @throws InvalidArgumentException When it adds a generated column, changes a column to an INTEGER or BOOLEAN
     *                                  type, or a name would be too long.
     *
     * @return list<string> An `ALTER TABLE ... ADD COLUMN` for each column added, an `UPDATE` for each type change's
     *                      `using` that runs only where the table holds rows, a rebuild for each foreign key or check
     *                      added, a `CREATE UNIQUE INDEX` for each unique, then a `CREATE INDEX` for each index.
     */
    #[Override]
    public function alterTable(Alteration $alteration): array
    {
        return (new SqliteAlterations())->statements($alteration);
    }

    /**
     * @return string The name from `sqlite_master`, or empty text.
     */
    #[Override]
    public function tableQuery(): string
    {
        return "SELECT coalesce((SELECT name FROM sqlite_master WHERE type = 'table' AND name = ?), '') AS found";
    }
}
