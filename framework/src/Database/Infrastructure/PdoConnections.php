<?php

declare(strict_types=1);

namespace AIC\Database\Infrastructure;

use AIC\Database\Contracts\DatabaseDriver;
use AIC\Database\Contracts\QueryException;
use AIC\Database\Domain\DatabaseConfig;
use PDO;
use Pdo\Pgsql;
use Pdo\Sqlite;
use PDOException;

/**
 * `PdoDatabase`'s connection (#369, out of it): Postgres over `Pdo\Pgsql`, or a
 * SQLite file over `Pdo\Sqlite` with foreign keys on, WAL, a busy timeout,
 * `regexp()` (`SqliteRegexp`, #370) and immediate transactions, so a transaction holds the write lock from its
 * start, as a locking read on Postgres would. Each opens on first use and is
 * held in a one-slot list per driver, the form elephc keeps an object's type
 * in (plan.md, native style).
 */
final class PdoConnections
{
    /**
     * The open Postgres connection in a one-slot list; empty until the first query.
     *
     * @var list<Pgsql>
     */
    private array $connection = [];

    /**
     * The open SQLite connection in a one-slot list; empty until the first query.
     *
     * @var list<Sqlite>
     */
    private array $sqlite = [];

    /**
     * @param DatabaseConfig $databaseConfig Where the database is, and which.
     */
    public function __construct(
        private readonly DatabaseConfig $databaseConfig,
    ) {
    }

    /**
     * @return bool Whether a transaction is open; with no connection yet, none is, and asking opens none.
     */
    public function inTransaction(): bool
    {
        $pgsql = $this->connection[0] ?? null;
        $sqlite = $this->sqlite[0] ?? null;

        return ($pgsql instanceof Pgsql && $pgsql->inTransaction()) || ($sqlite instanceof Sqlite && $sqlite->inTransaction());
    }

    /**
     * @throws PDOException   When the connection cannot be opened.
     * @throws QueryException Never on a choice of driver; as `pgsql()` declares.
     *
     * @return PDO The driver's connection, opened on first use.
     */
    public function pdo(): PDO
    {
        if ($this->databaseConfig->driver === DatabaseDriver::Sqlite) {
            return $this->sqliteFile();
        }

        return $this->pgsql();
    }

    /**
     * @throws PDOException   When the connection cannot be opened.
     * @throws QueryException When the database is SQLite.
     *
     * @return Pgsql The Postgres connection, opened on first use.
     */
    public function pgsql(): Pgsql
    {
        if ($this->databaseConfig->driver === DatabaseDriver::Sqlite) {
            throw new QueryException('SQLite has no LISTEN and no notifications.');
        }

        $open = $this->connection[0] ?? null;

        if ($open instanceof Pgsql) {
            return $open;
        }

        $config = $this->databaseConfig;
        $pgsql = new Pgsql(
            'pgsql:host=' . $config->host . ';port=' . $config->port . ';dbname=' . $config->database,
            $config->user,
            $config->password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false],
        );
        $this->connection = [$pgsql];

        return $pgsql;
    }

    /**
     * @throws PDOException When the file cannot be opened.
     *
     * @return Sqlite The SQLite file, opened on first use: foreign keys on, WAL, a five-second busy timeout and
     *                immediate transactions.
     */
    private function sqliteFile(): Sqlite
    {
        $open = $this->sqlite[0] ?? null;

        if ($open instanceof Sqlite) {
            return $open;
        }

        $sqlite = new Sqlite('sqlite:' . $this->databaseConfig->path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
            Sqlite::ATTR_TRANSACTION_MODE => Sqlite::TRANSACTION_MODE_IMMEDIATE,
        ]);
        $sqlite->createFunction('regexp', (new SqliteRegexp())->matches(...), 2, Sqlite::DETERMINISTIC);
        $sqlite->exec('PRAGMA foreign_keys = ON');
        $sqlite->exec('PRAGMA journal_mode = WAL');
        $this->sqlite = [$sqlite];

        return $sqlite;
    }
}
