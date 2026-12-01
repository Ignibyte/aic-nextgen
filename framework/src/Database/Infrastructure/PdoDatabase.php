<?php

declare(strict_types=1);

namespace AIC\Database\Infrastructure;

use AIC\Database\Contracts\Database;
use AIC\Database\Contracts\DatabaseDriver;
use AIC\Database\Contracts\QueryException;
use AIC\Database\Contracts\Row;
use AIC\Database\Contracts\Rows;
use AIC\Database\Contracts\SqlDialect;
use AIC\Database\Domain\DatabaseConfig;
use Override;
use PDO;
use PDOException;
use PDOStatement;

use function array_key_exists;
use function is_array;
use function is_string;
use function max;
use function preg_match;

/**
 * The database over PDO pgsql (a `Pdo\Pgsql`, for LISTEN and its
 * notifications, #314) or, since #369, PDO sqlite on a file. The connection
 * opens on the first query (`PdoConnections`) and serves the request for its
 * life. Each read closes its cursor once read (#372): an open SQLite statement
 * holds its read transaction, and so an old snapshot.
 */
final class PdoDatabase implements Database
{
    /** The driver's connection, opened on first use. */
    private readonly PdoConnections $pdoConnections;

    /** Narrows each fetched row. */
    private readonly PdoRows $pdoRows;

    /** The driver's SQL forms (#368). */
    private readonly SqlDialect $sqlDialect;

    /** Which database it is (#370). */
    private readonly DatabaseDriver $databaseDriver;

    /**
     * The savepoints open inside the transaction (#332): a begin inside an open
     * transaction sets `aic_<n>`, and its commit or roll back ends that one.
     */
    private int $savepoints = 0;

    /**
     * @param DatabaseConfig $databaseConfig Where the database is, and which.
     */
    public function __construct(
        DatabaseConfig $databaseConfig,
    ) {
        $this->databaseDriver = $databaseConfig->driver;
        $sqlite = $databaseConfig->driver === DatabaseDriver::Sqlite;
        $this->pdoConnections = new PdoConnections($databaseConfig);
        $this->pdoRows = new PdoRows($sqlite);
        $this->sqlDialect = $sqlite
            ? new SqliteDialect()
            : new PostgresDialect();
    }

    /**
     * @return SqlDialect The driver's SQL forms.
     */
    #[Override]
    public function dialect(): SqlDialect
    {
        return $this->sqlDialect;
    }

    /**
     * @return DatabaseDriver Postgres or SQLite, as configured.
     */
    #[Override]
    public function driver(): DatabaseDriver
    {
        return $this->databaseDriver;
    }

    /**
     * @param string                           $sql    The query, with `?` placeholders.
     * @param list<string|int|float|bool|null> $params The values for the placeholders, in order.
     *
     * @throws QueryException When the query fails or returns no row.
     *
     * @return Row The first row.
     */
    #[Override]
    public function fetchOne(string $sql, array $params): Row
    {
        $pdoStatement = $this->run($sql, $params);

        try {
            $row = $this->pdoRows->next($pdoStatement);
            $pdoStatement->closeCursor();
        } catch (PDOException $pdoException) {
            throw self::failure($pdoException);
        }

        if (!$row instanceof Row) {
            throw new QueryException('The query returned no row.');
        }

        return $row;
    }

    /**
     * @param string                           $sql    The query, with `?` placeholders.
     * @param list<string|int|float|bool|null> $params The values for the placeholders, in order.
     *
     * @throws QueryException When the query fails.
     *
     * @return Rows Every row, in order.
     */
    #[Override]
    public function fetchAll(string $sql, array $params): Rows
    {
        $pdoStatement = $this->run($sql, $params);

        $rows = [];

        try {
            $row = $this->pdoRows->next($pdoStatement);

            while ($row instanceof Row) {
                $rows[] = $row;
                $row = $this->pdoRows->next($pdoStatement);
            }

            $pdoStatement->closeCursor();
        } catch (PDOException $pdoException) {
            throw self::failure($pdoException);
        }

        return new Rows($rows);
    }

    /**
     * @return bool Whether a transaction is open (#309); with no connection yet, none is, and asking opens none.
     */
    #[Override]
    public function inTransaction(): bool
    {
        return $this->pdoConnections->inTransaction();
    }

    /**
     * @param string                           $sql    A statement, with `?` placeholders.
     * @param list<string|int|float|bool|null> $params The values for the placeholders, in order.
     *
     * @throws QueryException When the statement fails.
     *
     * @return int The number of rows it affected.
     */
    #[Override]
    public function execute(string $sql, array $params): int
    {
        return $this->run($sql, $params)->rowCount();
    }

    /**
     * @throws QueryException When a transaction or savepoint cannot begin.
     */
    #[Override]
    public function beginTransaction(): void
    {
        try {
            if ($this->inTransaction()) {
                $this->pdoConnections->pdo()->exec('SAVEPOINT aic_' . $this->savepoints);
                $this->savepoints += 1;

                return;
            }

            $this->savepoints = 0;
            $this->pdoConnections->pdo()->beginTransaction();
        } catch (PDOException $pdoException) {
            throw self::failure($pdoException);
        }
    }

    /**
     * @throws QueryException When the transaction cannot commit.
     */
    #[Override]
    public function commit(): void
    {
        try {
            if ($this->savepoints > 0) {
                $this->savepoints -= 1;
                $this->pdoConnections->pdo()->exec('RELEASE SAVEPOINT aic_' . $this->savepoints);

                return;
            }

            $this->pdoConnections->pdo()->commit();
        } catch (PDOException $pdoException) {
            throw self::failure($pdoException);
        }
    }

    /**
     * @throws QueryException When the transaction cannot roll back.
     */
    #[Override]
    public function rollBack(): void
    {
        try {
            if ($this->savepoints > 0) {
                $this->savepoints -= 1;
                $this->pdoConnections->pdo()->exec('ROLLBACK TO SAVEPOINT aic_' . $this->savepoints);
                $this->pdoConnections->pdo()->exec('RELEASE SAVEPOINT aic_' . $this->savepoints);

                return;
            }

            $this->pdoConnections->pdo()->rollBack();
        } catch (PDOException $pdoException) {
            throw self::failure($pdoException);
        }
    }

    /**
     * @param string $channel A lower-case identifier, 1 to 63 characters.
     *
     * @throws QueryException When the name is not one, or LISTEN fails. SQLite has no LISTEN: there it does nothing,
     *                        and `notification()` polls (#371).
     */
    #[Override]
    public function listen(string $channel): void
    {
        if (preg_match('/^[a-z_][a-z0-9_]{0,62}$/', $channel) !== 1) {
            throw new QueryException('"' . $channel . '" is not a channel: a lower-case identifier of up to 63 characters.');
        }

        if ($this->databaseDriver === DatabaseDriver::Sqlite) {
            return;
        }

        try {
            $this->pdoConnections->pgsql()->exec('LISTEN ' . $channel);
        } catch (PDOException $pdoException) {
            throw self::failure($pdoException);
        }
    }

    /**
     * @param int $timeoutMs How long to wait, in milliseconds; 0 only takes one already here.
     *
     * @throws QueryException When the wait fails.
     *
     * @return string The next notification's payload on a channel listened to; empty when none came in time. On
     *                SQLite, which has none, a wake (`*`) at most every quarter second, so a reader polls (#371).
     */
    #[Override]
    public function notification(int $timeoutMs): string
    {
        if ($this->databaseDriver === DatabaseDriver::Sqlite) {
            return $this->pdoConnections->poll(max(0, $timeoutMs));
        }

        try {
            $notice = $this->pdoConnections->pgsql()->getNotify(PDO::FETCH_ASSOC, max(0, $timeoutMs));

            if (!is_array($notice) || !array_key_exists('payload', $notice) || !is_string($notice['payload'])) {
                return '';
            }

            return $notice['payload'];
        } catch (PDOException $pdoException) {
            throw self::failure($pdoException);
        }
    }

    /**
     * @param string                           $sql    A statement, with `?` placeholders.
     * @param list<string|int|float|bool|null> $params The values for the placeholders, in order.
     *
     * @throws QueryException When it cannot be prepared or fails.
     *
     * @return PDOStatement The executed statement.
     */
    private function run(string $sql, array $params): PDOStatement
    {
        try {
            $statement = $this->pdoConnections->pdo()->prepare($sql);

            if (!$statement instanceof PDOStatement) {
                throw new QueryException('The query could not be prepared.');
            }

            $statement->execute($params);

            return $statement;
        } catch (PDOException $pdoException) {
            throw self::failure($pdoException);
        }
    }

    /**
     * @param PDOException $pdoException What PDO threw.
     *
     * @return QueryException The failure, naming only its SQLSTATE and the constraint it broke (#384).
     */
    private static function failure(PDOException $pdoException): QueryException
    {
        $sqlState = (string) $pdoException->getCode();

        return new QueryException(
            'The query failed: SQLSTATE ' . $sqlState . '.',
            0,
            $pdoException,
            (new PdoConstraints())->kind($sqlState, $pdoException->getMessage()),
        );
    }
}
