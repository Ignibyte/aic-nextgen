<?php

declare(strict_types=1);

namespace AIC\Entity\Domain;

use InvalidArgumentException;

use function preg_match;

/**
 * One named aggregate of a report (#356): a function over a field of the
 * group's rows, or over the rows themselves for a count, optionally over only
 * the rows that meet its own conditions. Its field may be the days from a
 * date field to a day (#357).
 */
final readonly class Aggregate
{
    /**
     * @param string             $alias             The column's name in the row, an identifier.
     * @param AggregateFunction  $aggregateFunction What it computes.
     * @param string|DaysBetween $field             The field it reads, a joined `prefix.field`, or days; empty only
     *                                              for a count of rows.
     * @param list<Condition>    $conditions        The conditions a row must meet to be read, all of them.
     * @param int                $scale             For an average, how many decimal places it is rounded to.
     *
     * @throws InvalidArgumentException When the alias is not an identifier, only a count names no field, or the
     *                                  scale is below 0.
     */
    public function __construct(
        public string $alias,
        public AggregateFunction $aggregateFunction,
        public string|DaysBetween $field = '',
        public array $conditions = [],
        public int $scale = 0,
    ) {
        if (preg_match('/^[a-z_][a-z0-9_]{0,62}$/', $alias) !== 1) {
            throw new InvalidArgumentException('An aggregate is named by an identifier; got "' . $alias . '".');
        }

        if ($field === '' && $aggregateFunction !== AggregateFunction::Count) {
            throw new InvalidArgumentException('Only a count reads no field; "' . $alias . '" names none.');
        }

        if ($scale < 0) {
            throw new InvalidArgumentException("An aggregate's scale is 0 or more, not " . $scale . '.');
        }
    }
}
