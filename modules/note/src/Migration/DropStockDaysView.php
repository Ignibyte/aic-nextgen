<?php

declare(strict_types=1);

namespace App\Note\Migration;

use AIC\Schema\Contracts\Migration;
use AIC\Schema\Contracts\Schema;
use InvalidArgumentException;
use Override;

/**
 * Drops the `stock_days` view (#358): the stock report reads its days as a
 * report over `stock_items` now, so the module holds no SQL.
 */
final readonly class DropStockDaysView implements Migration
{
    /**
     * @return string The version the ledger records it under.
     */
    #[Override]
    public function version(): string
    {
        return '2026_11_29_000010_drop_stock_days_view';
    }

    /**
     * @param Schema $schema Where the migration describes its tables.
     *
     * @throws InvalidArgumentException When the view's name is malformed.
     */
    #[Override]
    public function describe(Schema $schema): void
    {
        $schema->dropView('stock_days');
    }
}
