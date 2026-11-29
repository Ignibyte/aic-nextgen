<?php

declare(strict_types=1);

namespace AIC\Clock\Application;

use Psr\Clock\ClockInterface;

/**
 * The clock's date in the form an entity query takes (#355): today as a Date
 * field's value, so a module passes it into a condition as a bound value
 * instead of a view writing `current_date` in SQL.
 */
final readonly class ClockDates
{
    /**
     * @param ClockInterface $clock The clock it reads.
     */
    public function __construct(
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return string Today, `YYYY-MM-DD`, in the clock's time zone.
     */
    public function today(): string
    {
        return $this->clock->now()->format('Y-m-d');
    }
}
