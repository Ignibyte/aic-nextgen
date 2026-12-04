<?php

declare(strict_types=1);

namespace App\Ledger\Controller\Plugin;

use AIC\Controller\Contracts\Api;
use AIC\Controller\Contracts\ApiResponse;
use AIC\Controller\Domain\JsonResponse;
use AIC\Database\Contracts\QueryException;
use AIC\Database\Contracts\Row;
use AIC\Entity\Application\EntityStore;
use AIC\Module\Attribute\Tagged;
use App\Ledger\Contracts\LedgerLatest;
use App\Ledger\Service\LedgerOnceBody;
use InvalidArgumentException;
use Override;
use Psr\Http\Message\ServerRequestInterface;

/**
 * GET /ledger/once, made by bin/aic make:api (#122): the `LedgerLatest`
 * plugin asked twice for the newest entry, which it reads once and holds in a
 * `RequestRow` (#393); its profile shows one select on `ledger_entries`.
 */
final readonly class LedgerOnceApi implements Api
{
    /**
     * @param EntityStore  $entityStore The entity store the plugin reads through.
     * @param list<object> $latest      The LedgerLatest plugins (`#[Tagged]`): the one the ledger declares.
     */
    public function __construct(
        private EntityStore $entityStore,
        #[Tagged(LedgerLatest::class)]
        private array $latest,
    ) {
    }

    /**
     * @param ServerRequestInterface $serverRequest The request.
     *
     * @throws QueryException           When the read fails.
     * @throws InvalidArgumentException When a read value is invalid.
     *
     * @return ApiResponse Whether the ledger has an entry, and whether both asks answered the one row read.
     */
    #[Override]
    public function api(ServerRequestInterface $serverRequest): ApiResponse
    {
        [$first, $second] = [null, null];

        foreach ($this->latest as $plugin) {
            if (!($plugin instanceof LedgerLatest)) {
                continue;
            }

            [$first, $second] = [$plugin->latest($this->entityStore), $plugin->latest($this->entityStore)];
        }

        return new JsonResponse(new LedgerOnceBody($first instanceof Row, $first === $second));
    }
}
