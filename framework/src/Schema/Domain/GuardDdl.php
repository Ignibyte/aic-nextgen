<?php

declare(strict_types=1);

namespace AIC\Schema\Domain;

use InvalidArgumentException;

/**
 * One database's statements for the guards (#310, #370): Postgres's trigger
 * functions or SQLite's triggers.
 */
interface GuardDdl
{
    /**
     * @param Identifier $identifier The table.
     *
     * @throws InvalidArgumentException When a name would be longer than an identifier may be.
     *
     * @return list<string> What refuses every UPDATE and DELETE on it.
     */
    public function appendOnly(Identifier $identifier): array;

    /**
     * @param TableGuard $tableGuard A FinalOnce guard.
     *
     * @throws InvalidArgumentException When a name would be longer than an identifier may be.
     *
     * @return list<string> What refuses a DELETE of a row with a final value set, and an UPDATE changing a set one.
     */
    public function finalOnce(TableGuard $tableGuard): array;
}
