<?php

declare(strict_types=1);

namespace AIC\Database\Infrastructure;

use AIC\Database\Contracts\Capability;
use AIC\Database\Contracts\SqlDialect;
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
            Capability::Similarity, Capability::JsonContainment => true,
        };
    }

    /**
     * @return string `now()`.
     */
    #[Override]
    public function now(): string
    {
        return 'now()';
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
     * @param string $column A date or timestamp column.
     *
     * @return string `<column>::date::text`.
     */
    #[Override]
    public function dayText(string $column): string
    {
        return $column . '::date::text';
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
     * @param string $column A date or timestamp column.
     *
     * @return string `to_char(<column>, 'YYYY-MM')`.
     */
    #[Override]
    public function monthText(string $column): string
    {
        return 'to_char(' . $column . ", 'YYYY-MM')";
    }

    /**
     * @param string $column A date or timestamp column.
     *
     * @return string `to_char(<column>, 'YYYY')`.
     */
    #[Override]
    public function yearText(string $column): string
    {
        return 'to_char(' . $column . ", 'YYYY')";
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
}
