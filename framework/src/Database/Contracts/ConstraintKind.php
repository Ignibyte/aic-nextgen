<?php

declare(strict_types=1);

namespace AIC\Database\Contracts;

/**
 * Which constraint refused a write (#384), the same on Postgres and SQLite: Postgres names it by SQLSTATE, SQLite
 * answers 23000 for every one and names it in its message. `None` for a failure no constraint caused.
 */
enum ConstraintKind
{
    /** A foreign key: a referenced row is missing, or a referencing row stops a delete. */
    case ForeignKey;

    /** A unique key or a unique index, partial ones included. */
    case Unique;

    /** A check constraint. */
    case Check;

    /** A NOT NULL column. */
    case NotNull;

    /** A trigger guard, such as Schema's `appendOnly()` and `finalOnce()`. */
    case Guard;

    /** No constraint: any other failure. */
    case None;
}
