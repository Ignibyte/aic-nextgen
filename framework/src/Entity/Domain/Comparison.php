<?php

declare(strict_types=1);

namespace AIC\Entity\Domain;

/**
 * How a condition compares a field with its value (#184): the plain
 * operators, and since #311 a Json field holding a document
 * (`Contains`), text equal without case (`EqualsIgnoringCase`) and text alike
 * by trigrams (`Similar`, pg_trgm's `%` at its threshold); those three are
 * written by the database's dialect, not as an operator (#368). Against null only
 * Equals (`IS NULL`) and NotEquals (`IS NOT NULL`) apply. The strict `<`
 * joined in #358, for an export's age against the clock, and `>` in #362, for
 * a message newer than the owner's mark.
 */
enum Comparison: string
{
    case Equals = '=';
    case NotEquals = '<>';
    case LessOrEqual = '<=';
    case GreaterOrEqual = '>=';
    case LessThan = '<';
    case GreaterThan = '>';
    case Contains = 'contains';
    case EqualsIgnoringCase = 'lower';
    case Similar = 'similar';
}
