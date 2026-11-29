<?php

declare(strict_types=1);

namespace AIC\Entity\Domain;

/**
 * How a grouping folds a date or timestamp field (#356).
 */
enum DateBucket
{
    /** The field's own value. */
    case None;

    /** Its day, `YYYY-MM-DD`. */
    case Day;

    /** Its month, `YYYY-MM`. */
    case Month;

    /** Its year, `YYYY`. */
    case Year;
}
