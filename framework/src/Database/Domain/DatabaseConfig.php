<?php

declare(strict_types=1);

namespace AIC\Database\Domain;

use AIC\Database\Contracts\DatabaseDriver;
use InvalidArgumentException;

use function trim;

/**
 * Where the database is, as `config/database.php` returns it: a Postgres host,
 * port, database name and credentials, or since #369 a SQLite file's path.
 */
final readonly class DatabaseConfig
{
    /**
     * @param string         $host     The Postgres server's host name.
     * @param int            $port     Its port.
     * @param string         $database The database name.
     * @param string         $user     The user to connect as.
     * @param string         $password That user's password.
     * @param DatabaseDriver $driver   Postgres, or a SQLite file (#369).
     * @param string         $path     The SQLite file, made on first use; only for SQLite.
     *
     * @throws InvalidArgumentException When Postgres has a blank host or name, or a port out of range, or SQLite has
     *                                  no path.
     */
    public function __construct(
        public string $host,
        public int $port,
        public string $database,
        public string $user,
        public string $password,
        public DatabaseDriver $driver = DatabaseDriver::Pgsql,
        public string $path = '',
    ) {
        match ($driver) {
            DatabaseDriver::Pgsql => self::checkServer($host, $port, $database),
            DatabaseDriver::Sqlite => self::checkFile($path),
        };
    }

    /**
     * @param string $host     The server's host name.
     * @param int    $port     Its port.
     * @param string $database The database name.
     *
     * @throws InvalidArgumentException When the host or the name is blank, or the port is out of range.
     */
    private static function checkServer(string $host, int $port, string $database): void
    {
        if (trim($host) === '' || trim($database) === '' || $port < 1 || $port > 65_535) {
            throw new InvalidArgumentException('DatabaseConfig: a host, a port of 1 to 65535 and a database name are required.');
        }
    }

    /**
     * @param string $path The SQLite file.
     *
     * @throws InvalidArgumentException When it is blank.
     */
    private static function checkFile(string $path): void
    {
        if (trim($path) === '') {
            throw new InvalidArgumentException('DatabaseConfig: SQLite needs the path of its file.');
        }
    }
}
