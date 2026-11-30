<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Database\Contracts\Database;
use AIC\Database\Contracts\QueryException;
use AIC\Schema\Domain\Ddl;

use function explode;
use function str_starts_with;
use function strlen;
use function substr;

/**
 * Runs a migration's statement (#370): a plain one as it is, a
 * `Ddl::WHEN_ROWS` one only where its table holds rows, a `Ddl::REBUILD`
 * one through `SqliteRebuild`.
 */
final readonly class MarkedStatements
{
    /**
     * @param Database $database The database, inside the migration's transaction.
     */
    public function __construct(
        private Database $database,
    ) {
    }

    /**
     * @param string $statement A statement with no placeholders, marked or not.
     *
     * @throws QueryException When it fails.
     */
    public function run(string $statement): void
    {
        if (str_starts_with($statement, Ddl::REBUILD)) {
            [$table, $clause] = self::marked($statement, Ddl::REBUILD);
            (new SqliteRebuild($this->database))->add($table, $clause);

            return;
        }

        if (!str_starts_with($statement, Ddl::WHEN_ROWS)) {
            $this->database->execute($statement, []);

            return;
        }

        [$table, $update] = self::marked($statement, Ddl::WHEN_ROWS);
        $rows = $this->database->fetchOne('SELECT CASE WHEN EXISTS (SELECT 1 FROM ' . $table . ') THEN 1 ELSE 0 END AS found', []);

        if ($rows->int('found') !== 1) {
            return;
        }

        $this->database->execute($update, []);
    }

    /**
     * @param string $statement A marked statement.
     * @param string $mark      Its mark.
     *
     * @return array{string, string} Its table, then the rest after the first newline.
     */
    private static function marked(string $statement, string $mark): array
    {
        $parts = explode("\n", substr($statement, strlen($mark)), 2);

        return [$parts[0], $parts[1] ?? ''];
    }
}
