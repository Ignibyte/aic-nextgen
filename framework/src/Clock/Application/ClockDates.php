<?php

declare(strict_types=1);

namespace AIC\Clock\Application;

use InvalidArgumentException;
use Psr\Clock\ClockInterface;

/**
 * The clock's date in the form an entity query takes (#355): today as a Date
 * field's value, and an instant some days back as a Timestamp field's (#358),
 * so a module passes it into a condition as a bound value instead of a view
 * writing `current_date` or `now()` in SQL.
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

    /**
     * @param int $days How many days back, 0 or more.
     *
     * @throws InvalidArgumentException When the days are below 0.
     *
     * @return string The instant that many days of 24 hours before the clock's now, `YYYY-MM-DD HH:MM:SS+HH:MM` in its
     *                time zone: a Timestamp, CreatedAt or UpdatedAt field's value.
     */
    public function daysAgo(int $days): string
    {
        if ($days < 0) {
            throw new InvalidArgumentException('A cut-off is 0 days back or more, not ' . $days . '.');
        }

        $now = $this->clock->now();

        return $now->setTimestamp($now->getTimestamp() - $days * 86_400)->format('Y-m-d H:i:sP');
    }
}
