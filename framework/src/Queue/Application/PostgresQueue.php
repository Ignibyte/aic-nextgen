<?php

declare(strict_types=1);

namespace AIC\Queue\Application;

use AIC\Database\Contracts\Capability;
use AIC\Database\Contracts\Database;
use AIC\Database\Contracts\DatabaseDriver;
use AIC\Database\Contracts\QueryException;
use AIC\Database\Contracts\Row;
use AIC\Queue\Domain\ReservedJob;
use AIC\Session\Domain\StringMapJson;
use JsonException;

/**
 * The job queue in Postgres (#46). Workers take jobs with `FOR UPDATE SKIP
 * LOCKED`, so several can share the table; a reservation older than ten
 * minutes belongs to a worker that died, and the job is due again. Each job is
 * on a named queue (#336): `default` for the site's own, a worker's name for
 * an interpreted worker's.
 */
final readonly class PostgresQueue
{
    /** The site's own queue. */
    public const string DEFAULT = 'default';

    /**
     * @param Database      $database      The database, with the job tables (CreateJobTables).
     * @param StringMapJson $stringMapJson Encodes payloads.
     */
    public function __construct(
        private Database $database,
        private StringMapJson $stringMapJson = new StringMapJson(),
    ) {
    }

    /**
     * @param string                $job          The job's name in the registry.
     * @param array<string, string> $values       Its payload.
     * @param int                   $delaySeconds How long it waits before it is due.
     *
     * @throws JsonException  When the payload cannot be encoded.
     * @throws QueryException When the job cannot be stored.
     *
     * @psalm-taint-sink client_upload $values
     */
    public function dispatch(string $job, array $values, int $delaySeconds): void
    {
        $this->dispatchTo(self::DEFAULT, $job, $values, $delaySeconds);
    }

    /**
     * @param string                $queue        The queue: a worker's name, or `default`.
     * @param string                $job          The job's name on that queue.
     * @param array<string, string> $values       Its payload.
     * @param int                   $delaySeconds How long it waits before it is due.
     *
     * @throws JsonException  When the payload cannot be encoded.
     * @throws QueryException When the job cannot be stored.
     *
     * @return int Its id, which `QueueRecords::state()` reads (#336).
     *
     * @psalm-taint-sink client_upload $values
     */
    public function dispatchTo(string $queue, string $job, array $values, int $delaySeconds): int
    {
        return $this->database->fetchOne(
            'INSERT INTO aic_jobs (queue, job, payload, attempts, available_at)'
            . ' VALUES (?, ?, ?, 0, ' . $this->database->dialect()->time()->later('?') . ') RETURNING id',
            [$queue, $job, $this->stringMapJson->encode($values), $delaySeconds],
        )->int('id');
    }

    /**
     * Takes the oldest due job on a queue and counts the attempt.
     *
     * @param string $queue The queue to take from.
     *
     * @throws QueryException When the queue cannot be read.
     *
     * @return ReservedJob|null The job; null when none is due.
     */
    public function reserve(string $queue = self::DEFAULT): ?ReservedJob
    {
        $time = $this->database->dialect()->time();
        $skipLocked = $this->database->dialect()->supports(Capability::RowLocks)
            ? ' FOR UPDATE SKIP LOCKED'
            : '';
        $row = $this->database->fetchAll(
            'UPDATE aic_jobs SET reserved_at = ' . $time->now() . ', attempts = attempts + 1 WHERE id = ('
            . 'SELECT id FROM aic_jobs WHERE queue = ? AND available_at <= ' . $time->now()
            . ' AND (reserved_at IS NULL OR reserved_at < ' . $time->later('-600') . ')'
            . ' ORDER BY id' . $skipLocked . ' LIMIT 1) RETURNING id, job, payload, attempts',
            [$queue],
        )->first();

        if (!$row instanceof Row) {
            return null;
        }

        return new ReservedJob($row->int('id'), $row->string('job'), $row->string('payload'), $row->int('attempts'));
    }

    /**
     * @param int $id A reserved job, done.
     *
     * @throws QueryException When it cannot be removed.
     */
    public function delete(int $id): void
    {
        $this->database->execute('DELETE FROM aic_jobs WHERE id = ?', [$id]);
    }

    /**
     * @param int $id           A reserved job to try again.
     * @param int $delaySeconds How long it waits.
     *
     * @throws QueryException When it cannot be released.
     */
    public function release(int $id, int $delaySeconds): void
    {
        $this->database->execute(
            'UPDATE aic_jobs SET reserved_at = NULL, available_at = ' . $this->database->dialect()->time()->later('?') . ' WHERE id = ?',
            [$delaySeconds, $id],
        );
    }

    /**
     * Moves a job to the failed record, in one transaction, keeping its queue
     * and its id.
     *
     * @param ReservedJob $reservedJob The job.
     * @param string      $reason      Why it failed.
     *
     * @throws QueryException When it cannot be moved.
     */
    public function bury(ReservedJob $reservedJob, string $reason): void
    {
        $this->database->beginTransaction();
        $this->database->execute(
            'INSERT INTO aic_failed_jobs (queue, job_id, job, payload, attempts, reason, failed_at)'
            . ' SELECT queue, id, job, payload, ?, ?, ' . $this->database->dialect()->time()->now() . ' FROM aic_jobs WHERE id = ?',
            [$reservedJob->attempts, $reason, $reservedJob->id],
        );
        $this->delete($reservedJob->id);
        $this->database->commit();
    }

    /**
     * @param int $id A failed job's id.
     *
     * @throws QueryException When the queue cannot be changed.
     *
     * @return bool Whether it was failed and is queued again now, on its queue under its id, with its attempts
     *              from 0 (#208, #336).
     */
    public function retry(int $id): bool
    {
        $this->database->beginTransaction();
        $key = $this->database->driver() === DatabaseDriver::Sqlite
            ? 'job_id'
            : "coalesce(job_id, nextval(pg_get_serial_sequence('aic_jobs', 'id')))";
        $overriding = $this->database->driver() === DatabaseDriver::Sqlite
            ? ''
            : ' OVERRIDING SYSTEM VALUE';
        $queued = $this->database->execute(
            'INSERT INTO aic_jobs (id, queue, job, payload, attempts, available_at)' . $overriding
            . ' SELECT ' . $key . ', queue, job, payload, 0, ' . $this->database->dialect()->time()->now()
            . ' FROM aic_failed_jobs WHERE id = ?',
            [$id],
        );
        $this->database->execute('DELETE FROM aic_failed_jobs WHERE id = ?', [$id]);
        $this->database->commit();

        return $queued === 1;
    }

    /**
     * @param int $id A failed job's id.
     *
     * @throws QueryException When the record cannot be changed.
     *
     * @return bool Whether it was in the failed record and is gone now (#262).
     */
    public function discard(int $id): bool
    {
        return $this->database->execute('DELETE FROM aic_failed_jobs WHERE id = ?', [$id]) === 1;
    }
}
