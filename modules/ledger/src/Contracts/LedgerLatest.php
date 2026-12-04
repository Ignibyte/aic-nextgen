<?php

declare(strict_types=1);

namespace App\Ledger\Contracts;

use AIC\Database\Contracts\QueryException;
use AIC\Database\Contracts\Row;
use AIC\Entity\Application\EntityStore;
use InvalidArgumentException;

/**
 * Ledger Latest: an interface of the module, made by bin/aic make:interface
 * (#319), for the methods its implementations share. The ledger's newest
 * entry, a plugin read once per request (#393).
 */
interface LedgerLatest
{
    /**
     * @param EntityStore $entityStore The entity store.
     *
     * @throws QueryException           When the query fails.
     * @throws InvalidArgumentException When a constructed value or argument is invalid.
     *
     * @return Row|null The newest entry; null when the ledger has none.
     */
    public function latest(EntityStore $entityStore): ?Row;
}
