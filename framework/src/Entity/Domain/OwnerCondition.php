<?php

declare(strict_types=1);

namespace AIC\Entity\Domain;

use InvalidArgumentException;

use function in_array;

/**
 * A relation's condition that compares a related row's field with the owner
 * row's own column (#362): a chat's messages whose `seq` is above the chat's
 * `staff_seen`. Both sides are columns, so it binds nothing.
 */
final readonly class OwnerCondition
{
    /**
     * @param string     $field      A field of the relation's target.
     * @param Comparison $comparison How it is compared: Equals, NotEquals, the four orderings or EqualsIgnoringCase.
     * @param string     $ownerField A field of the owner's entity type, or its key.
     *
     * @throws InvalidArgumentException When the comparison is Contains or Similar.
     */
    public function __construct(
        public string $field,
        public Comparison $comparison,
        public string $ownerField,
    ) {
        if (in_array($comparison, [Comparison::Contains, Comparison::Similar], true)) {
            throw new InvalidArgumentException(
                'An owner condition compares two columns by value or order, not by ' . $comparison->name . '.',
            );
        }
    }
}
