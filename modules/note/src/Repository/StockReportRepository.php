<?php

declare(strict_types=1);

namespace App\Note\Repository;

use AIC\Database\Contracts\QueryException;
use AIC\Database\Contracts\Row;
use AIC\Entity\Application\EntityStore;
use AIC\Entity\Domain\Aggregate;
use AIC\Entity\Domain\AggregateFunction;
use AIC\Entity\Domain\DateBucket;
use AIC\Entity\Domain\Direction;
use AIC\Entity\Domain\EntityType;
use AIC\Entity\Domain\Grouping;
use App\Note\Entity\NoteTypes;
use App\Note\Entity\StockDay;
use InvalidArgumentException;

use function array_map;

/**
 * The stock report (#191): per day the stock came in, how many items and what
 * they are worth, one report over `stock_items` (#358; a `stock_days` view
 * until then).
 */
final readonly class StockReportRepository
{
    /**
     * The `stock_items` table.
     */
    private EntityType $entityType;

    /**
     * @param EntityStore $entityStore The entity store.
     * @param NoteTypes   $noteTypes   The module's entity types, `stock_items` among them.
     *
     * @throws InvalidArgumentException When a type is declared wrongly.
     */
    public function __construct(
        private EntityStore $entityStore,
        NoteTypes $noteTypes,
    ) {
        $this->entityType = $noteTypes->stockItems();
    }

    /**
     * @param int    $count How many of the latest days to read.
     * @param string $day   One day, `YYYY-MM-DD`; empty for the latest.
     *
     * @throws QueryException           When the query fails.
     * @throws InvalidArgumentException When the count is below 1, or a constructed value is invalid.
     *
     * @return list<StockDay> The latest days stock came in, or that day, newest first.
     */
    public function days(int $count, string $day): array
    {
        if ($count < 1) {
            throw new InvalidArgumentException('The report reads 1 day or more, not ' . $count . '.');
        }

        $entityQuery = $this->entityStore->query($this->entityType);

        if ($day !== '') {
            $entityQuery->where('added_on', $day);
        }

        $rows = $entityQuery->totals()->report(
            [new Grouping('added_on', 'added_on', DateBucket::None, Direction::Descending)],
            [new Aggregate('items', AggregateFunction::Count), new Aggregate('worth', AggregateFunction::Sum, 'price')],
            $count,
        );

        return array_map(
            static fn (Row $row): StockDay => new StockDay($row->string('added_on'), $row->int('items'), $row->string('worth')),
            $rows->all(),
        );
    }
}
