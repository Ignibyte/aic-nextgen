<?php

declare(strict_types=1);

namespace AIC\Entity\Domain;

/**
 * The whole days from a date field's date to a given day (#357), such as how
 * long an item has been in stock by the clock's today: an integer a report
 * groups by or aggregates, the day bound as a value.
 */
final readonly class DaysBetween
{
    /**
     * @param string      $field       A Date, Timestamp, CreatedAt or UpdatedAt field of the queried type.
     * @param CalendarDay $calendarDay The day counted to.
     */
    public function __construct(
        public string $field,
        public CalendarDay $calendarDay,
    ) {
    }
}
