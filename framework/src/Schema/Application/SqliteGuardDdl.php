<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Schema\Domain\GuardDdl;
use AIC\Schema\Domain\Identifier;
use AIC\Schema\Domain\TableGuard;
use InvalidArgumentException;
use Override;

use function implode;

/**
 * SQLite triggers for the guards (#310, #370): each refuses the write with
 * `RAISE(ABORT, …)`, which PDO answers as SQLSTATE 23000. SQLite has no
 * TRUNCATE: a DELETE without WHERE fires the row triggers.
 */
final readonly class SqliteGuardDdl implements GuardDdl
{
    /**
     * @param Identifier $identifier The table.
     *
     * @throws InvalidArgumentException When a trigger name would be longer than an identifier may be.
     *
     * @return list<string> A trigger refusing every UPDATE and one refusing every DELETE.
     */
    #[Override]
    public function appendOnly(Identifier $identifier): array
    {
        $table = $identifier->value;
        $refuse = " BEGIN SELECT RAISE(ABORT, 'The table " . $table . " is append-only.'); END";

        return [
            'CREATE TRIGGER IF NOT EXISTS ' . (new Identifier($table . '_append_only'))->value . ' BEFORE UPDATE ON ' . $table
                . ' FOR EACH ROW' . $refuse,
            'CREATE TRIGGER IF NOT EXISTS ' . (new Identifier($table . '_no_delete'))->value . ' BEFORE DELETE ON ' . $table
                . ' FOR EACH ROW' . $refuse,
        ];
    }

    /**
     * @param TableGuard $tableGuard A FinalOnce guard.
     *
     * @throws InvalidArgumentException When a trigger name would be longer than an identifier may be.
     *
     * @return list<string> A trigger refusing a DELETE of a row with a final value set, and one refusing an UPDATE
     *                      that changes a set one.
     */
    #[Override]
    public function finalOnce(TableGuard $tableGuard): array
    {
        $table = $tableGuard->table->value;
        $set = [];
        $changed = [];

        foreach ($tableGuard->columns as $identifier) {
            $set[] = 'OLD.' . $identifier->value . ' IS NOT NULL';
            $changed[] = '(OLD.' . $identifier->value . ' IS NOT NULL AND NEW.' . $identifier->value . ' IS NOT OLD.'
                . $identifier->value . ')';
        }

        return [
            'CREATE TRIGGER IF NOT EXISTS ' . (new Identifier($table . '_final_delete'))->value . ' BEFORE DELETE ON ' . $table
                . ' FOR EACH ROW WHEN ' . implode(' OR ', $set) . " BEGIN SELECT RAISE(ABORT, 'A row of " . $table
                . " holding a final value cannot be deleted.'); END",
            'CREATE TRIGGER IF NOT EXISTS ' . (new Identifier($table . '_final_once'))->value . ' BEFORE UPDATE ON ' . $table
                . ' FOR EACH ROW WHEN ' . implode(' OR ', $changed) . " BEGIN SELECT RAISE(ABORT, 'A final value of "
                . $table . " cannot change.'); END",
        ];
    }
}
