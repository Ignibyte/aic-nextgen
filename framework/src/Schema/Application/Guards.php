<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Schema\Domain\GuardDdl;
use AIC\Schema\Domain\GuardKind;
use AIC\Schema\Domain\TableGuard;
use InvalidArgumentException;

/**
 * Writes a guard (#310) in one database's statements (#370).
 */
final readonly class Guards
{
    /**
     * @param GuardDdl   $guardDdl   The database's guard statements.
     * @param TableGuard $tableGuard A guard.
     *
     * @throws InvalidArgumentException When a name would be longer than an identifier may be.
     *
     * @return list<string> Its statements.
     */
    public function statements(GuardDdl $guardDdl, TableGuard $tableGuard): array
    {
        return match ($tableGuard->guardKind) {
            GuardKind::AppendOnly => $guardDdl->appendOnly($tableGuard->table),
            GuardKind::FinalOnce => $guardDdl->finalOnce($tableGuard),
        };
    }
}
