<?php

declare(strict_types=1);

namespace AIC\Database\Contracts;

/**
 * The time forms databases write differently (#371): the statement's time, a
 * time some bound seconds from it, and the whole seconds until a stored time.
 * A timestamp column takes and compares what they give.
 */
interface TimeSql
{
    /**
     * @return string The statement's current time.
     */
    public function now(): string;

    /**
     * @param string $seconds A mark (`?`) bound to a whole number of seconds.
     *
     * @return string The current time that many seconds on.
     */
    public function later(string $seconds): string;

    /**
     * @param string $column A timestamp column.
     *
     * @return string The whole seconds from now until it, rounded up; negative once it has passed.
     */
    public function secondsUntil(string $column): string;

    /**
     * @param string $column A timestamp column.
     *
     * @return string Its Unix time in whole seconds, as an integer.
     */
    public function epoch(string $column): string;

    /**
     * @param string $seconds A mark (`?`) bound to a Unix time in whole seconds.
     *
     * @return string That time, as a timestamp column takes it.
     */
    public function fromEpoch(string $seconds): string;

    /**
     * @param string $column A timestamp column.
     *
     * @return string Its UTC time as text, `YYYY-MM-DDTHH:MM:SSZ`.
     */
    public function iso(string $column): string;

    /**
     * @param string $sql A timestamp column or a bound mark.
     *
     * @return string It as compared and ordered: as it is where the database keeps times as instants, as a number
     *                of days where it keeps them as text, so a zone offset or a fraction compares rightly.
     */
    public function instant(string $sql): string;
}
