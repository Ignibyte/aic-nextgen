<?php

declare(strict_types=1);

namespace App\Ledger\Service;

use AIC\Database\Contracts\QueryException;
use AIC\Entity\Application\Transactions;
use App\Ledger\Entity\LedgerNotes;
use App\Ledger\Repository\LedgerRepository;
use Closure;
use Throwable;

use function array_merge;

/**
 * GET /ledger/guards' work (#310): each step writes in a dry run (#388) and
 * most end with a write the database refuses, so the append-only table keeps
 * nothing. The lines show what each guard said, by SQLSTATE: 23001 an
 * append-only or final-once guard, 23514 a check, 23505 a unique partial
 * index, 428C9 a write to a generated column; and by the constraint kind each
 * database names (#384).
 */
final readonly class LedgerGuards
{
    /**
     * @param Transactions     $transactions     Runs each step and rolls it back.
     * @param LedgerRepository $ledgerRepository Writes and reads the entries and reviews.
     */
    public function __construct(
        private Transactions $transactions,
        private LedgerRepository $ledgerRepository,
    ) {
    }

    /**
     * @throws Throwable When a step fails for a reason other than a refused write.
     *
     * @return LedgerLines Each step and what came of it.
     */
    public function body(): LedgerLines
    {
        $generated = $this->transactions->dryRun($this->generated());

        return new LedgerLines('steps', array_merge(
            $generated instanceof LedgerNotes ? $generated->lines : [],
            $this->attempt('change an entry', $this->changed()),
            $this->attempt('delete an entry', $this->deleted()),
            $this->attempt('write a total', $this->written()),
            $this->attempt('enter no crates', $this->unchecked()),
            $this->attempt('decide an open review', $this->decided([])),
            $this->attempt('change a decision', $this->decided([['decision' => 'rejected']])),
            $this->attempt('open a second review', $this->reopened()),
            $this->attempt('delete a decided review', $this->withdrawn()),
            $this->attempt('decide unsigned', $this->unsigned()),
        ));
    }

    /**
     * @param string                 $step The step's name.
     * @param Closure(): LedgerNotes $work Its writes.
     *
     * @throws Throwable When the work fails for a reason other than a refused write.
     *
     * @return list<string> The step and whether its writes were allowed or what refused them.
     */
    private function attempt(string $step, Closure $work): array
    {
        try {
            $this->transactions->dryRun($work);

            return [$step . ': allowed'];
        } catch (QueryException $queryException) {
            return [$step . ': ' . $queryException->getMessage() . ' (' . $queryException->constraintKind->name . ')'];
        }
    }

    /**
     * @return Closure(): LedgerNotes Writes an entry and reads its generated total and label.
     */
    private function generated(): Closure
    {
        $ledgerRepository = $this->ledgerRepository;

        return static function () use ($ledgerRepository): LedgerNotes {
            $row = $ledgerRepository->read($ledgerRepository->entry([]));

            return new LedgerNotes(['total: ' . $row->string('total'), 'label: ' . $row->string('label')]);
        };
    }

    /**
     * @return Closure(): LedgerNotes Writes an entry, then changes it.
     */
    private function changed(): Closure
    {
        $ledgerRepository = $this->ledgerRepository;

        return static function () use ($ledgerRepository): LedgerNotes {
            $ledgerRepository->change($ledgerRepository->entry([]), ['quantity' => 4]);

            return new LedgerNotes();
        };
    }

    /**
     * @return Closure(): LedgerNotes Writes an entry, then deletes it.
     */
    private function deleted(): Closure
    {
        $ledgerRepository = $this->ledgerRepository;

        return static function () use ($ledgerRepository): LedgerNotes {
            $ledgerRepository->remove($ledgerRepository->entry([]));

            return new LedgerNotes();
        };
    }

    /**
     * @return Closure(): LedgerNotes Writes an entry naming its own total.
     */
    private function written(): Closure
    {
        $ledgerRepository = $this->ledgerRepository;

        return static function () use ($ledgerRepository): LedgerNotes {
            $ledgerRepository->entry(['total' => '1.00']);

            return new LedgerNotes();
        };
    }

    /**
     * @return Closure(): LedgerNotes Writes an entry of no crates.
     */
    private function unchecked(): Closure
    {
        $ledgerRepository = $this->ledgerRepository;

        return static function () use ($ledgerRepository): LedgerNotes {
            $ledgerRepository->entry(['quantity' => 0]);

            return new LedgerNotes();
        };
    }

    /**
     * @param list<array<string, string>> $changes What to decide after the first decision, in order.
     *
     * @return Closure(): LedgerNotes Opens a review, decides it, then makes each change.
     */
    private function decided(array $changes): Closure
    {
        $ledgerRepository = $this->ledgerRepository;

        return static function () use ($ledgerRepository, $changes): LedgerNotes {
            $review = $ledgerRepository->review($ledgerRepository->entry([]), []);
            $ledgerRepository->decide($review, ['decision' => 'approved', 'reviewer' => 'Ada']);

            foreach ($changes as $change) {
                $ledgerRepository->decide($review, $change);
            }

            return new LedgerNotes();
        };
    }

    /**
     * @return Closure(): LedgerNotes Opens two reviews of one entry.
     */
    private function reopened(): Closure
    {
        $ledgerRepository = $this->ledgerRepository;

        return static function () use ($ledgerRepository): LedgerNotes {
            $entry = $ledgerRepository->entry([]);
            $ledgerRepository->review($entry, []);
            $ledgerRepository->review($entry, []);

            return new LedgerNotes();
        };
    }

    /**
     * @return Closure(): LedgerNotes Writes a decided review, then deletes it.
     */
    private function withdrawn(): Closure
    {
        $ledgerRepository = $this->ledgerRepository;

        return static function () use ($ledgerRepository): LedgerNotes {
            $entry = $ledgerRepository->entry([]);
            $ledgerRepository->withdraw($ledgerRepository->review($entry, ['decision' => 'approved', 'reviewer' => 'Grace']));

            return new LedgerNotes();
        };
    }

    /**
     * @return Closure(): LedgerNotes Writes a decision with no reviewer.
     */
    private function unsigned(): Closure
    {
        $ledgerRepository = $this->ledgerRepository;

        return static function () use ($ledgerRepository): LedgerNotes {
            $ledgerRepository->review($ledgerRepository->entry([]), ['decision' => 'rejected']);

            return new LedgerNotes();
        };
    }
}
