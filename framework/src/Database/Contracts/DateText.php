<?php

declare(strict_types=1);

namespace AIC\Database\Contracts;

/**
 * A date's part as text (#369): its day, month or year, as a report groups by.
 */
enum DateText
{
    /** `YYYY-MM-DD`. */
    case Day;

    /** `YYYY-MM`. */
    case Month;

    /** `YYYY`. */
    case Year;
}
