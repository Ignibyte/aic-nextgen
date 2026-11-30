<?php

declare(strict_types=1);

namespace AIC\Database\Infrastructure;

use AIC\Database\Contracts\Capability;
use AIC\Database\Contracts\DateText;
use AIC\Database\Contracts\DecimalSql;
use AIC\Database\Contracts\SqlDialect;
use AIC\Database\Contracts\TimeSql;
use Override;

use function implode;

/**
 * Postgres's forms of the SQL databases write differently (#368): pg_trgm's
 * similarity, jsonb's paths and containment, `ILIKE`, and dates by casts and
 * `to_char()`. It has every optional form.
 */
final readonly class PostgresDialect implements SqlDialect
{
    /**
     * @param Capability $capability An optional form.
     *
     * @return bool Always true: Postgres has each.
     */
    #[Override]
    public function supports(Capability $capability): bool
    {
        return match ($capability) {
            Capability::Similarity, Capability::JsonContainment, Capability::RowLocks, Capability::ExactDecimals => true,
        };
    }

    /**
     * @return TimeSql Postgres's time forms.
     */
    #[Override]
    public function time(): TimeSql
    {
        return new PostgresTime();
    }

    /**
     * @param bool $value A bool.
     *
     * @return string `true` or `false`, which Postgres reads into a boolean.
     */
    #[Override]
    public function boolean(bool $value): string
    {
        return $value
            ? 'true'
            : 'false';
    }

    /**
     * @param string   $column   A date or timestamp column.
     * @param DateText $dateText Its day, month or year.
     *
     * @return string `<column>::date::text` or `to_char(<column>, 'YYYY-MM')` or `'YYYY'`.
     */
    #[Override]
    public function dateText(string $column, DateText $dateText): string
    {
        return match ($dateText) {
            DateText::Day => $column . '::date::text',
            DateText::Month => 'to_char(' . $column . ", 'YYYY-MM')",
            DateText::Year => 'to_char(' . $column . ", 'YYYY')",
        };
    }

    /**
     * @param string $column A date or timestamp column.
     *
     * @return string `(?::date - <column>::date)`.
     */
    #[Override]
    public function daysTo(string $column): string
    {
        return '(?::date - ' . $column . '::date)';
    }

    /**
     * @param string $column A JSON column.
     *
     * @return string `<column> #>> ?::text[]`.
     */
    #[Override]
    public function jsonText(string $column): string
    {
        return $column . ' #>> ?::text[]';
    }

    /**
     * @param list<string> $keys A path's keys.
     *
     * @return string The path as a text array literal, `{a,b}`.
     */
    #[Override]
    public function jsonPath(array $keys): string
    {
        return '{' . implode(',', $keys) . '}';
    }

    /**
     * @param string $column A JSON column.
     *
     * @return string `<column> @> ?::jsonb`.
     */
    #[Override]
    public function jsonContains(string $column): string
    {
        return $column . ' @> ?::jsonb';
    }

    /**
     * @param string $column A text column.
     *
     * @return string `similarity(<column>, ?)::text`.
     */
    #[Override]
    public function similarity(string $column): string
    {
        return 'similarity(' . $column . ', ?)::text';
    }

    /**
     * @param string $column A text column.
     *
     * @return string `<column> % ?`, pg_trgm's operator at its threshold.
     */
    #[Override]
    public function similarTo(string $column): string
    {
        return $column . ' % ?';
    }

    /**
     * @param string $column A column.
     *
     * @return string `<column> ILIKE ?`.
     */
    #[Override]
    public function likeIgnoringCase(string $column): string
    {
        return $column . ' ILIKE ?';
    }

    /**
     * @param list<string> $keys Identifier keys.
     *
     * @return string `jsonb_build_object('<key>', ?::text, …)`.
     */
    #[Override]
    public function jsonObject(array $keys): string
    {
        $pairs = [];

        foreach ($keys as $key) {
            $pairs[] = "'" . $key . "', ?::text";
        }

        return 'jsonb_build_object(' . implode(', ', $pairs) . ')';
    }

    /**
     * @return DecimalSql Postgres's numeric forms.
     */
    #[Override]
    public function decimals(): DecimalSql
    {
        return new PostgresDecimals();
    }

    /**
     * @return string `SELECT version() AS version`.
     */
    #[Override]
    public function versionQuery(): string
    {
        return 'SELECT version() AS version';
    }

    /**
     * @return string `SELECT current_setting(?) AS value`.
     */
    #[Override]
    public function settingQuery(): string
    {
        return 'SELECT current_setting(?) AS value';
    }
}
