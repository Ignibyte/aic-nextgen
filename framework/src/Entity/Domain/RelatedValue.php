<?php

declare(strict_types=1);

namespace AIC\Entity\Domain;

use InvalidArgumentException;

use function preg_match;

/**
 * A computed column over a relation's rows (#362): per owner row, how many
 * related rows meet the conditions, or the Sum, Minimum or Maximum of a field
 * of theirs. A Count is an integer; the rest are text, null when no row.
 */
final readonly class RelatedValue
{
    /**
     * @param string                         $alias             The column's name in the row, an identifier.
     * @param string                         $relation          One of the queried type's relations, not Polymorphic.
     * @param AggregateFunction              $aggregateFunction Count, Sum, Minimum or Maximum.
     * @param string                         $field             A field of the relation's target; empty to count rows.
     * @param list<Condition|OwnerCondition> $conditions        What a related row meets to count.
     *
     * @throws InvalidArgumentException When the alias is not an identifier, the function is Average, or a Sum, Minimum or
     *                                  Maximum names no field.
     */
    public function __construct(
        public string $alias,
        public string $relation,
        public AggregateFunction $aggregateFunction,
        public string $field = '',
        public array $conditions = [],
    ) {
        if (preg_match('/^[a-z_][a-z0-9_]{0,62}$/', $alias) !== 1) {
            throw new InvalidArgumentException('A related value is named by an identifier; got "' . $alias . '".');
        }

        if ($aggregateFunction === AggregateFunction::Average) {
            throw new InvalidArgumentException('A related value is a Count, Sum, Minimum or Maximum, not an Average.');
        }

        if ($field === '' && $aggregateFunction !== AggregateFunction::Count) {
            throw new InvalidArgumentException('The related value "' . $alias . '" takes a field to ' . $aggregateFunction->name . '.');
        }
    }
}
