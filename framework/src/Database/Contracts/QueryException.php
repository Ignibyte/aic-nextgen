<?php

declare(strict_types=1);

namespace AIC\Database\Contracts;

use RuntimeException;
use Throwable;

/**
 * A query failed, or returned no row where one was required. The message names
 * the SQLSTATE and never a credential; `$constraintKind` names the constraint
 * that refused a write, alike on every database (#384).
 */
final class QueryException extends RuntimeException
{
    /**
     * @param string         $message        What failed, naming the SQLSTATE.
     * @param int            $code           Unused: 0.
     * @param Throwable|null $previous       What the driver threw, if anything.
     * @param ConstraintKind $constraintKind The constraint that refused the write; None for any other failure.
     */
    public function __construct(
        string $message = '',
        int $code = 0,
        ?Throwable $previous = null,
        public readonly ConstraintKind $constraintKind = ConstraintKind::None,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
