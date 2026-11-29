<?php

declare(strict_types=1);

namespace AIC\Entity\Domain;

/**
 * What an aggregate computes over a group's rows (#356).
 */
enum AggregateFunction
{
    /** How many rows, or how many hold a value in the field when one is named; an integer. */
    case Count;

    /** The field's sum, `0` when no row holds one; an Integer or Numeric field, as text. */
    case Sum;

    /** The field's average, rounded to the aggregate's scale, null when no row holds one; as text. */
    case Average;

    /** The field's smallest value, null when no row holds one; as text. */
    case Minimum;

    /** The field's largest value, null when no row holds one; as text. */
    case Maximum;
}
