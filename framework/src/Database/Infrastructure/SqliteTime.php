<?php

declare(strict_types=1);

namespace AIC\Database\Infrastructure;

use AIC\Database\Contracts\TimeSql;
use Override;

/**
 * SQLite's time forms (#371): times as ISO 8601 UTC text to the millisecond,
 * `YYYY-MM-DDTHH:MM:SS.SSSZ`, which compare as they sort, so every timestamp
 * AIC writes there takes this one form; seconds by `julianday()`.
 */
final readonly class SqliteTime implements TimeSql
{
    /**
     * @return string `strftime('%Y-%m-%dT%H:%M:%fZ', 'now')`.
     */
    #[Override]
    public function now(): string
    {
        return "strftime('%Y-%m-%dT%H:%M:%fZ', 'now')";
    }

    /**
     * @param string $seconds A mark bound to whole seconds.
     *
     * @return string `strftime(…, 'now', <seconds> || ' seconds')`.
     */
    #[Override]
    public function later(string $seconds): string
    {
        return "strftime('%Y-%m-%dT%H:%M:%fZ', 'now', " . $seconds . " || ' seconds')";
    }

    /**
     * @param string $column A timestamp column in the form `now()` writes.
     *
     * @return string The whole seconds from now until it, by `strftime('%s')`: SQLite has `ceil()` only when built
     *                with its math functions, which the compiled site's is not.
     */
    #[Override]
    public function secondsUntil(string $column): string
    {
        return "(CAST(strftime('%s', " . $column . ") AS integer) - CAST(strftime('%s', 'now') AS integer))";
    }

    /**
     * @param string $column A timestamp column.
     *
     * @return string `CAST(strftime('%s', <column>) AS integer)`.
     */
    #[Override]
    public function epoch(string $column): string
    {
        return "CAST(strftime('%s', " . $column . ') AS integer)';
    }

    /**
     * @param string $seconds A mark bound to a Unix time.
     *
     * @return string `strftime(…, <seconds>, 'unixepoch')`, in the form `now()` writes.
     */
    #[Override]
    public function fromEpoch(string $seconds): string
    {
        return "strftime('%Y-%m-%dT%H:%M:%fZ', " . $seconds . ", 'unixepoch')";
    }

    /**
     * @param string $column A timestamp column.
     *
     * @return string `strftime('%Y-%m-%dT%H:%M:%SZ', <column>)`.
     */
    #[Override]
    public function iso(string $column): string
    {
        return "strftime('%Y-%m-%dT%H:%M:%SZ', " . $column . ')';
    }

    /**
     * @param string $sql A timestamp column or mark, ISO 8601 text with or without an offset.
     *
     * @return string `julianday(<sql>)`, which reads the offset.
     */
    #[Override]
    public function instant(string $sql): string
    {
        return 'julianday(' . $sql . ')';
    }
}
