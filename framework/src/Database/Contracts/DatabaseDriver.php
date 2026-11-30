<?php

declare(strict_types=1);

namespace AIC\Database\Contracts;

/**
 * Which database an app runs on (#369): Postgres, the default and the one
 * production runs, or a SQLite file, so an app runs with no server.
 */
enum DatabaseDriver
{
    /** A Postgres server, over PDO pgsql. */
    case Pgsql;

    /** A SQLite file, over PDO sqlite. */
    case Sqlite;
}
