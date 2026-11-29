<?php

declare(strict_types=1);

namespace AIC\Entity\Domain;

use InvalidArgumentException;

use function checkdate;
use function preg_match;
use function substr;

/**
 * A real calendar day written `YYYY-MM-DD` (#357), as a report counts days to
 * one and a range of buckets runs between two.
 */
final readonly class CalendarDay
{
    /**
     * @param string $day The day, `YYYY-MM-DD`.
     *
     * @throws InvalidArgumentException When it is malformed or no such day exists.
     */
    public function __construct(
        public string $day,
    ) {
        if (
            preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $day) !== 1
            || !checkdate((int) substr($day, 5, 2), (int) substr($day, 8, 2), (int) substr($day, 0, 4))
        ) {
            throw new InvalidArgumentException('A day is a real YYYY-MM-DD date; got "' . $day . '".');
        }
    }
}
