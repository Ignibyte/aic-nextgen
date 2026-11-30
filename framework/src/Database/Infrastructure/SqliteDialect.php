<?php

declare(strict_types=1);

namespace AIC\Database\Infrastructure;

use AIC\Database\Contracts\Capability;
use AIC\Database\Contracts\DateText;
use AIC\Database\Contracts\SqlDialect;
use LogicException;
use Override;

use function ctype_digit;
use function implode;

/**
 * SQLite's forms of the SQL databases write differently (#369): times as
 * ISO 8601 text from `strftime()`, bools as 1 and 0, days by `julianday()`,
 * JSON through json1's `json_extract()` and `json_object()`. It has no row
 * locks: its transactions begin immediate and so hold the write lock.
 * It has neither similarity nor JSON containment, so the entity layer never
 * asks it for either.
 */
final readonly class SqliteDialect implements SqlDialect
{
    /**
     * @param Capability $capability An optional form.
     *
     * @return bool Always false: SQLite has no trigram similarity, no JSON containment, no row locks and no exact
     *              decimal type.
     */
    #[Override]
    public function supports(Capability $capability): bool
    {
        return match ($capability) {
            Capability::Similarity, Capability::JsonContainment, Capability::RowLocks, Capability::ExactDecimals => false,
        };
    }

    /**
     * @return string The current UTC time to the millisecond, `YYYY-MM-DDTHH:MM:SS.SSSZ`.
     */
    #[Override]
    public function now(): string
    {
        return "strftime('%Y-%m-%dT%H:%M:%fZ', 'now')";
    }

    /**
     * @param bool $value A bool.
     *
     * @return int 1 or 0, as SQLite keeps a boolean.
     */
    #[Override]
    public function boolean(bool $value): int
    {
        return $value
            ? 1
            : 0;
    }

    /**
     * @param string   $column   A date or timestamp column.
     * @param DateText $dateText Its day, month or year.
     *
     * @return string `date(<column>)` or `strftime('%Y-%m', <column>)` or `'%Y'`.
     */
    #[Override]
    public function dateText(string $column, DateText $dateText): string
    {
        return match ($dateText) {
            DateText::Day => 'date(' . $column . ')',
            DateText::Month => "strftime('%Y-%m', " . $column . ')',
            DateText::Year => "strftime('%Y', " . $column . ')',
        };
    }

    /**
     * @param string $column A date or timestamp column.
     *
     * @return string `CAST(julianday(?) - julianday(date(<column>)) AS integer)`.
     */
    #[Override]
    public function daysTo(string $column): string
    {
        return 'CAST(julianday(?) - julianday(date(' . $column . ')) AS integer)';
    }

    /**
     * @param string $column A JSON column.
     *
     * @return string `json_extract(<column>, ?)`.
     */
    #[Override]
    public function jsonText(string $column): string
    {
        return 'json_extract(' . $column . ', ?)';
    }

    /**
     * @param list<string> $keys A path's keys: identifiers, or digits for an array index.
     *
     * @return string The path as json1 reads it: `$.a[0].b`.
     */
    #[Override]
    public function jsonPath(array $keys): string
    {
        $steps = [];

        foreach ($keys as $key) {
            $steps[] = ctype_digit($key)
                ? '[' . $key . ']'
                : '.' . $key;
        }

        return '$' . implode('', $steps);
    }

    /**
     * @param string $column A JSON column.
     *
     * @throws LogicException Always: SQLite has no JSON containment, and `supports()` says so.
     */
    #[Override]
    public function jsonContains(string $column): never
    {
        throw new LogicException('SQLite has no JSON containment for ' . $column . '.');
    }

    /**
     * @param string $column A text column.
     *
     * @throws LogicException Always: SQLite has no similarity, and `supports()` says so.
     */
    #[Override]
    public function similarity(string $column): never
    {
        throw new LogicException('SQLite has no similarity for ' . $column . '.');
    }

    /**
     * @param string $column A text column.
     *
     * @throws LogicException Always: SQLite has no similarity, and `supports()` says so.
     */
    #[Override]
    public function similarTo(string $column): never
    {
        throw new LogicException('SQLite has no similarity for ' . $column . '.');
    }

    /**
     * @param string $column A column.
     *
     * @return string `lower(<column>) LIKE lower(?) ESCAPE '\'`: SQLite's LIKE has no escape character of its own.
     */
    #[Override]
    public function likeIgnoringCase(string $column): string
    {
        return 'lower(' . $column . ") LIKE lower(?) ESCAPE '\\'";
    }

    /**
     * @param list<string> $keys Identifier keys.
     *
     * @return string `json_object('<key>', CAST(? AS text), …)`.
     */
    #[Override]
    public function jsonObject(array $keys): string
    {
        $pairs = [];

        foreach ($keys as $key) {
            $pairs[] = "'" . $key . "', CAST(? AS text)";
        }

        return 'json_object(' . implode(', ', $pairs) . ')';
    }

    /**
     * @param string $sql A decimal, kept as exact text.
     *
     * @return string `CAST(<sql> AS REAL)`.
     */
    #[Override]
    public function number(string $sql): string
    {
        return 'CAST(' . $sql . ' AS REAL)';
    }

    /**
     * @return string `SELECT 'SQLite ' || sqlite_version() AS version`.
     */
    #[Override]
    public function versionQuery(): string
    {
        return "SELECT 'SQLite ' || sqlite_version() AS version";
    }

    /**
     * @return string The library's version under any name (`server_version` is the one asked): SQLite has no
     *                server settings.
     */
    #[Override]
    public function settingQuery(): string
    {
        return 'SELECT sqlite_version() AS value WHERE ? IS NOT NULL';
    }
}
