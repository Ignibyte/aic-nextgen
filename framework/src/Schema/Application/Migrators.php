<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Database\Contracts\Database;
use AIC\Database\Contracts\DatabaseDriver;

/**
 * Makes the migrator for the database it runs on (#370): Postgres's DDL and
 * vocabulary, or SQLite's.
 */
final readonly class Migrators
{
    /**
     * @param Database     $database   The database.
     * @param list<object> $migrations The Migrations, in module order.
     *
     * @return Migrator Its migrator.
     */
    public function migrator(Database $database, array $migrations): Migrator
    {
        if ($database->driver() === DatabaseDriver::Sqlite) {
            $sqliteExpressions = new SqliteExpressions();

            return new Migrator(
                $database,
                new SqliteDdl(),
                $migrations,
                new SchemaVocabulary(new ColumnTypeFactory(), $sqliteExpressions, new SqliteDefaults($sqliteExpressions)),
            );
        }

        return new Migrator($database, new PostgresDdl(), $migrations);
    }
}
