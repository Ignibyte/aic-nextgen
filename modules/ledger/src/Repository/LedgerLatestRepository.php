<?php

declare(strict_types=1);

namespace App\Ledger\Repository;

use AIC\Database\Contracts\QueryException;
use AIC\Database\Contracts\Row;
use AIC\Entity\Application\EntityStore;
use AIC\Entity\Application\RequestRow;
use App\Ledger\Contracts\LedgerLatest;
use App\Ledger\Entity\LedgerTypes;
use InvalidArgumentException;
use Override;

/**
 * The `LedgerLatest` plugin (#393): the ledger's newest entry, read on the
 * request's first call and held in a `RequestRow` for the rest of it. The
 * generated provider builds it with no arguments, once per request, so the
 * holder comes from its constructor's default, as Lotline's dealership plugin
 * keeps its profile.
 */
final readonly class LedgerLatestRepository implements LedgerLatest
{
    /**
     * @param RequestRow $requestRow The newest entry, once read.
     */
    public function __construct(
        private RequestRow $requestRow = new RequestRow(),
    ) {
    }

    /**
     * @param EntityStore $entityStore The entity store.
     *
     * @throws QueryException           When the query fails.
     * @throws InvalidArgumentException When a constructed value or argument is invalid.
     *
     * @return Row|null The newest entry; null when the ledger has none.
     */
    #[Override]
    public function latest(EntityStore $entityStore): ?Row
    {
        return $this->requestRow->held()
            ? $this->requestRow->row()
            : $this->requestRow->hold($entityStore->query((new LedgerTypes())->entries())->orderByDescending('id')->first());
    }
}
