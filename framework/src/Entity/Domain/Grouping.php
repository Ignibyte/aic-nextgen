<?php

declare(strict_types=1);

namespace AIC\Entity\Domain;

use InvalidArgumentException;

use function preg_match;

/**
 * One key a report groups its rows by (#356): a field, or a joined
 * `prefix.field`, and for a date or timestamp field of the queried type the
 * bucket it folds into.
 */
final readonly class Grouping
{
    /**
     * @param string     $alias      The column's name in the row, an identifier.
     * @param string     $field      The field grouped by.
     * @param DateBucket $dateBucket How a date or timestamp field is folded; None for the value itself.
     *
     * @throws InvalidArgumentException When the alias is not an identifier.
     */
    public function __construct(
        public string $alias,
        public string $field,
        public DateBucket $dateBucket = DateBucket::None,
    ) {
        if (preg_match('/^[a-z_][a-z0-9_]{0,62}$/', $alias) !== 1) {
            throw new InvalidArgumentException('A grouping is named by an identifier; got "' . $alias . '".');
        }
    }
}
