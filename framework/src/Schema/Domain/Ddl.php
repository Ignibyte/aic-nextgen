<?php

declare(strict_types=1);

namespace AIC\Schema\Domain;

use InvalidArgumentException;

/**
 * The DDL one database writes for the schema AST (#370): Postgres's or
 * SQLite's, chosen by the database the migrator runs on.
 */
interface Ddl
{
    /**
     * The prefix of a statement that runs only when its table holds rows, followed by the table and a newline: a
     * type change's copy on SQLite, whose `using` may be SQL only Postgres reads, and which has nothing to copy on a
     * fresh database.
     */
    public const string WHEN_ROWS = '-- aic:when-rows ';

    /**
     * The prefix of a table rebuild, followed by the table, a newline and the table constraint the rebuilt table
     * adds: SQLite adds no foreign key or check to a table, so the migrator remakes it with the constraint.
     */
    public const string REBUILD = '-- aic:rebuild ';

    /**
     * The prefix of an identity added to a table, followed by the table, a newline and the column: SQLite numbers
     * only an INTEGER primary key, so the migrator remakes the table with the column as that key and the old
     * primary key as a unique (#371).
     */
    public const string IDENTITY = '-- aic:identity ';

    /**
     * @param Identifier $identifier An extension's name.
     *
     * @return list<string> What enables it; none on a database without extensions.
     */
    public function createExtension(Identifier $identifier): array;

    /**
     * @param View $view A view to create, or to drop when it has no SELECT (#358).
     *
     * @return list<string> Its statements.
     */
    public function view(View $view): array;

    /**
     * @param Table $table A table.
     *
     * @throws InvalidArgumentException When the database cannot hold it, or a name would be too long.
     *
     * @return string Its `CREATE TABLE`.
     */
    public function createTable(Table $table): string;

    /**
     * @param Table $table A table.
     *
     * @throws InvalidArgumentException When the database lacks an index's method, or a name would be too long.
     *
     * @return list<string> A `CREATE INDEX` for each of its indexes.
     */
    public function createIndexes(Table $table): array;

    /**
     * @param TableGuard $tableGuard A guard on a table (#310).
     *
     * @throws InvalidArgumentException When a name would be too long.
     *
     * @return list<string> What makes it hold.
     */
    public function createGuard(TableGuard $tableGuard): array;

    /**
     * @param Alteration $alteration Changes to an existing table.
     *
     * @throws InvalidArgumentException When the database cannot make one in place, or a name would be too long.
     *
     * @return list<string> Its statements.
     */
    public function alterTable(Alteration $alteration): array;

    /**
     * @return string A query answering, as `found`, the name of a table bound by name (`?`), or empty text when the
     *                database has none of that name.
     */
    public function tableQuery(): string;
}
