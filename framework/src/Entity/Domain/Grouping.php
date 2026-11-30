<?php

declare(strict_types=1);

namespace AIC\Entity\Domain;

use InvalidArgumentException;

use function preg_match;

/**
 * One key a report groups its rows by (#356): a field, or a joined
 * `prefix.field`, and for a date or timestamp field of the queried type the
 * bucket it folds into; or the days from a date field to a day (#357). The
 * report is ordered by its groupings, each in its direction (#358).
 */
final readonly class Grouping
{
    /**
     * @param string             $alias      The column's name in the row, an identifier.
     * @param string|DaysBetween $field      The field grouped by, or the days from a date field to a day.
     * @param DateBucket         $dateBucket How a date or timestamp field is folded; None for the value itself, and
     *                                       for days.
     * @param Direction          $direction  The order of the report's rows by this grouping.
     *
     * @throws InvalidArgumentException When the alias is not an identifier, or days meet a bucket.
     */
    public function __construct(
        public string $alias,
        public string|DaysBetween $field,
        public DateBucket $dateBucket = DateBucket::None,
        public Direction $direction = Direction::Ascending,
    ) {
        if (preg_match('/^[a-z_][a-z0-9_]{0,62}$/', $alias) !== 1) {
            throw new InvalidArgumentException('A grouping is named by an identifier; got "' . $alias . '".');
        }

        if ($field instanceof DaysBetween && $dateBucket !== DateBucket::None) {
            throw new InvalidArgumentException('Days are a number: "' . $alias . '" groups them with no date bucket.');
        }
    }
}
