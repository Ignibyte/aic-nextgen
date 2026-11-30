<?php

declare(strict_types=1);

namespace AIC\Database\Infrastructure;

use AIC\Database\Contracts\TimeSql;
use Override;

/**
 * Postgres's time forms (#371): `now()`, `make_interval()` and `extract(epoch …)`.
 */
final readonly class PostgresTime implements TimeSql
{
    /**
     * @return string `now()`.
     */
    #[Override]
    public function now(): string
    {
        return 'now()';
    }

    /**
     * @param string $seconds A mark bound to whole seconds.
     *
     * @return string `now() + make_interval(secs => <seconds>)`.
     */
    #[Override]
    public function later(string $seconds): string
    {
        return 'now() + make_interval(secs => ' . $seconds . ')';
    }

    /**
     * @param string $column A timestamptz column.
     *
     * @return string `CAST(ceil(extract(epoch FROM <column> - now())) AS integer)`.
     */
    #[Override]
    public function secondsUntil(string $column): string
    {
        return 'CAST(ceil(extract(epoch FROM ' . $column . ' - now())) AS integer)';
    }

    /**
     * @param string $column A timestamptz column.
     *
     * @return string `CAST(extract(epoch FROM <column>) AS bigint)`.
     */
    #[Override]
    public function epoch(string $column): string
    {
        return 'CAST(extract(epoch FROM ' . $column . ') AS bigint)';
    }

    /**
     * @param string $seconds A mark bound to a Unix time.
     *
     * @return string `to_timestamp(<seconds>)`.
     */
    #[Override]
    public function fromEpoch(string $seconds): string
    {
        return 'to_timestamp(' . $seconds . ')';
    }

    /**
     * @param string $column A timestamptz column.
     *
     * @return string `to_char(<column> AT TIME ZONE 'UTC', 'YYYY-MM-DD"T"HH24:MI:SS"Z"')`.
     */
    #[Override]
    public function iso(string $column): string
    {
        return 'to_char(' . $column . " AT TIME ZONE 'UTC', 'YYYY-MM-DD\"T\"HH24:MI:SS\"Z\"')";
    }

    /**
     * @param string $sql A timestamptz column or mark.
     *
     * @return string It, unchanged: Postgres compares timestamptz as instants.
     */
    #[Override]
    public function instant(string $sql): string
    {
        return $sql;
    }
}
