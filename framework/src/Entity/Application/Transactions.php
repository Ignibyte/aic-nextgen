<?php

declare(strict_types=1);

namespace AIC\Entity\Application;

use AIC\Database\Contracts\Database;
use Closure;
use Throwable;

/**
 * A closure's reads and writes in one transaction that answers the closure's value (#388): committed when it
 * returns (`value()`, so a write's out-value is returned, never filled in a mutable one) or always rolled back
 * (`dryRun()`, for steps that only report). `EntityStore::transaction()` stays for work that answers nothing.
 */
final readonly class Transactions
{
    /**
     * @param Database $database The database the work runs on.
     */
    public function __construct(
        private Database $database,
    ) {
    }

    /**
     * @param Closure(): object $work The reads and writes to make together, answering what came of them.
     *
     * @throws Throwable Whatever the work throws, after the transaction is rolled back.
     *
     * @return object What the work answered, once committed; the caller narrows it (`instanceof`), as a compiled
     *                site knows it only as an object.
     */
    public function value(Closure $work): object
    {
        $this->database->beginTransaction();
        $committed = false;

        try {
            $value = $work();
            $this->database->commit();
            $committed = true;
        } finally {
            if (!$committed && $this->database->inTransaction()) {
                $this->database->rollBack();
            }
        }

        return $value;
    }

    /**
     * @param Closure(): object $work The reads and writes to try.
     *
     * @throws Throwable Whatever the work throws, after the transaction is rolled back.
     *
     * @return object What the work answered, narrowed by the caller; its writes are rolled back all the same.
     */
    public function dryRun(Closure $work): object
    {
        $this->database->beginTransaction();

        try {
            return $work();
        } finally {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
        }
    }
}
