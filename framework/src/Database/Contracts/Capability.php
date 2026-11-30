<?php

declare(strict_types=1);

namespace AIC\Database\Contracts;

/**
 * A query form only some databases have (#368): a query that needs one its
 * dialect lacks is refused when it is built.
 */
enum Capability
{
    /** A trigram similarity score between a text field and a bound text (pg_trgm's `similarity()`). */
    case Similarity;

    /** Whether a JSON field contains a bound JSON document (jsonb's `@>`). */
    case JsonContainment;

    /**
     * A locking read (`FOR UPDATE OF <table>`). Without it a locking read takes no clause: SQLite's transactions
     * begin immediate, so each already holds the database's write lock from its start (#369).
     */
    case RowLocks;

    /**
     * Decimals that compare and order as numbers where they are kept (Postgres's numeric). Without it a Numeric
     * field, kept as exact text, is compared, ordered and taken the least or greatest of through `number()` (#374).
     */
    case ExactDecimals;
}
