<?php

declare(strict_types=1);

namespace AIC\Database\Infrastructure;

use AIC\Database\Contracts\ConstraintKind;

use function str_contains;

/**
 * Names the constraint a failed write broke (#384). Postgres gives each kind its
 * own SQLSTATE; SQLite answers 23000 for all of them and names the kind in its
 * message, a trigger guard's `RAISE(ABORT, …)` being any other 23000.
 */
final readonly class PdoConstraints
{
    /** The start of SQLite's message for each kind. */
    private const array SQLITE = [
        'CHECK constraint failed' => ConstraintKind::Check,
        'FOREIGN KEY constraint failed' => ConstraintKind::ForeignKey,
        'NOT NULL constraint failed' => ConstraintKind::NotNull,
        'UNIQUE constraint failed' => ConstraintKind::Unique,
    ];

    /**
     * @param string $sqlState The failure's SQLSTATE.
     * @param string $message  The driver's message.
     *
     * @return ConstraintKind The constraint that refused the write; None for any other failure.
     */
    public function kind(string $sqlState, string $message): ConstraintKind
    {
        if ($sqlState !== '23000') {
            return self::postgres($sqlState);
        }

        foreach (self::SQLITE as $start => $constraintKind) {
            if (str_contains($message, $start)) {
                return $constraintKind;
            }
        }

        return ConstraintKind::Guard;
    }

    /**
     * @param string $sqlState A Postgres SQLSTATE.
     *
     * @return ConstraintKind The kind it names; None for any other failure.
     */
    private static function postgres(string $sqlState): ConstraintKind
    {
        return match ($sqlState) {
            '23001' => ConstraintKind::Guard,
            '23502' => ConstraintKind::NotNull,
            '23503' => ConstraintKind::ForeignKey,
            '23505' => ConstraintKind::Unique,
            '23514' => ConstraintKind::Check,
            default => ConstraintKind::None,
        };
    }
}
