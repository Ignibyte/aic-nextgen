<?php

declare(strict_types=1);

namespace AIC\Database\Contracts;

/**
 * The SQL forms databases write differently (#368), each a fragment the
 * entity layer puts into its queries. Forms they share (RETURNING, ON
 * CONFLICT, FILTER, window functions, `lower()`, `coalesce()`, `CAST`) stay
 * standard SQL in the renderers, which ask `supports()` before writing an
 * optional form. Every column given is safe to write into SQL.
 */
interface SqlDialect
{
    /**
     * @param Capability $capability An optional form.
     *
     * @return bool Whether this database has it.
     */
    public function supports(Capability $capability): bool;

    /**
     * @return string The statement's current time, as a timestamp column takes it.
     */
    public function now(): string;

    /**
     * @param bool $value A condition's or a column's bool.
     *
     * @return string|int It as bound.
     */
    public function boolean(bool $value): string|int;

    /**
     * @param string   $column   A date or timestamp column.
     * @param DateText $dateText Its day, month or year.
     *
     * @return string That part as text: `YYYY-MM-DD`, `YYYY-MM` or `YYYY`.
     */
    public function dateText(string $column, DateText $dateText): string;

    /**
     * @param string $column A date or timestamp column.
     *
     * @return string The days from its day to a bound day (`?`, `YYYY-MM-DD`), as an integer.
     */
    public function daysTo(string $column): string;

    /**
     * @param string $column A JSON column.
     *
     * @return string The text at a bound path (`?`, bound as `jsonPath()` gives it); null where there is none.
     */
    public function jsonText(string $column): string;

    /**
     * @param list<string> $keys A path's keys, checked by `JsonValue`.
     *
     * @return string The path as `jsonText()` binds it.
     */
    public function jsonPath(array $keys): string;

    /**
     * @param string $column A JSON column.
     *
     * @return string Whether it contains a bound JSON document (`?`).
     */
    public function jsonContains(string $column): string;

    /**
     * @param string $column A text column.
     *
     * @return string Its similarity to a bound text (`?`), from 0 to 1, as text.
     */
    public function similarity(string $column): string;

    /**
     * @param string $column A text column.
     *
     * @return string Whether it is alike a bound text (`?`) by the database's similarity threshold.
     */
    public function similarTo(string $column): string;

    /**
     * @param string $column A column.
     *
     * @return string Whether its text matches a bound `LIKE` pattern (`?`), ignoring case.
     */
    public function likeIgnoringCase(string $column): string;

    /**
     * @param list<string> $keys Identifier keys, each paired with a bound text (`?`) in order.
     *
     * @return string A JSON object of them, as a JSON column takes it.
     */
    public function jsonObject(array $keys): string;

    /**
     * @param string $sql A decimal: a column or a bound mark.
     *
     * @return string It as a number to compute with (#374).
     */
    public function number(string $sql): string;

    /**
     * @return string A query answering the database's version line as `version`.
     */
    public function versionQuery(): string;

    /**
     * @return string A query answering a setting bound by name (`?`) as `value`.
     */
    public function settingQuery(): string;
}
