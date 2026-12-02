<?php

declare(strict_types=1);

namespace App\Ledger\Service;

use AIC\Cache\Application\PostgresCache;
use AIC\Cache\Application\PostgresLocks;
use AIC\Database\Contracts\QueryException;
use AIC\Entity\Application\Transactions;
use App\Ledger\Entity\LedgerNotes;
use InvalidArgumentException;
use LogicException;
use Throwable;

use function array_merge;

/**
 * GET /ledger/cache's work (#312): a value put, read and forgotten, one
 * remembered across two reads, a counter counted up and down, a lock held
 * around work, tried while free, refused outside a transaction and held to
 * the end of one. It forgets its keys, so it leaves the cache as it found it.
 */
final readonly class LedgerCache
{
    /**
     * @param PostgresCache $postgresCache The cache.
     * @param PostgresLocks $postgresLocks The locks.
     * @param Transactions  $transactions  Opens the transaction a transaction lock needs.
     */
    public function __construct(
        private PostgresCache $postgresCache,
        private PostgresLocks $postgresLocks,
        private Transactions $transactions,
    ) {
    }

    /**
     * @throws Throwable When a key is malformed, a read, a write or a lock fails, or a locked closure throws.
     *
     * @return LedgerLines Each step and what came of it.
     */
    public function body(): LedgerLines
    {
        return new LedgerLines('steps', array_merge($this->values(), $this->locks()));
    }

    /**
     * @throws InvalidArgumentException When a key is malformed.
     * @throws QueryException           When a read or a write fails.
     *
     * @return list<string> What the cache answered for a value put, read and forgotten.
     */
    private function values(): array
    {
        $postgresCache = $this->postgresCache;
        $postgresCache->forget('ledger:greeting');

        $lines = ['before: ' . ($postgresCache->get('ledger:greeting') ?? 'missing')];
        $postgresCache->put('ledger:greeting', 'hello', 60);
        $lines[] = 'put: ' . ($postgresCache->get('ledger:greeting') ?? 'missing');
        $postgresCache->forget('ledger:greeting');
        $lines[] = 'forgotten: ' . ($postgresCache->get('ledger:greeting') ?? 'missing');

        return array_merge($lines, $this->counts());
    }

    /**
     * @throws InvalidArgumentException When a key is malformed.
     * @throws QueryException           When a read or a write fails.
     *
     * @return list<string> What a remembered value and a counter answered.
     */
    private function counts(): array
    {
        $postgresCache = $this->postgresCache;
        $postgresCache->forget('ledger:computed');

        $first = $postgresCache->remember('ledger:computed', 60, static fn (): string => 'computed first');
        $second = $postgresCache->remember('ledger:computed', 60, static fn (): string => 'computed again');
        $postgresCache->forget('ledger:computed');
        $postgresCache->forget('ledger:hits');

        $counts = [
            $postgresCache->increment('ledger:hits', 1, 60),
            $postgresCache->increment('ledger:hits', 2, 60),
            $postgresCache->increment('ledger:hits', -1, 60),
        ];
        $postgresCache->forget('ledger:hits');

        return ['remembered: ' . $first . ', then ' . $second, 'counted: ' . $counts[0] . ', ' . $counts[1] . ', ' . $counts[2]];
    }

    /**
     * @throws Throwable When a key is malformed, a read, a write or a lock fails, or a locked closure throws.
     *
     * @return list<string> What each lock did: held around work, tried while free, refused outside a transaction,
     *                      held inside one.
     */
    private function locks(): array
    {
        $postgresLocks = $this->postgresLocks;
        $postgresLocks->around('ledger:close-month', static function (): void {
        });
        $free = $postgresLocks->tryAround('ledger:close-month', static function (): void {
        });
        $lines = $free
            ? ['around: held', 'tried: held']
            : ['around: held'];
        $lines[] = 'free: ' . ($free ? 'yes' : 'no');

        try {
            $postgresLocks->holdForTransaction('ledger:close-month');
        } catch (LogicException $logicException) {
            $lines[] = 'outside a transaction: ' . $logicException->getMessage();
        }

        return array_merge($lines, $this->inTransaction());
    }

    /**
     * @throws Throwable When the lock or the transaction fails.
     *
     * @return list<string> What a lock held inside a transaction did, as the transaction answers it.
     */
    private function inTransaction(): array
    {
        $postgresLocks = $this->postgresLocks;
        $ledgerNotes = $this->transactions->value(static function () use ($postgresLocks): LedgerNotes {
            $postgresLocks->holdForTransaction('ledger:close-month');

            return new LedgerNotes(['inside a transaction: held']);
        });

        return $ledgerNotes instanceof LedgerNotes
            ? $ledgerNotes->lines
            : [];
    }
}
