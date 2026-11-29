<?php

declare(strict_types=1);

namespace App\Note\Repository;

use AIC\Database\Contracts\QueryException;
use AIC\Database\Contracts\Row;
use AIC\Entity\Application\EntityStore;
use AIC\Entity\Domain\Aggregate;
use AIC\Entity\Domain\AggregateFunction;
use AIC\Entity\Domain\Condition;
use AIC\Entity\Domain\DateBucket;
use AIC\Entity\Domain\EntityType;
use AIC\Entity\Domain\Field;
use AIC\Entity\Domain\FieldType;
use AIC\Entity\Domain\Grouping;
use App\Note\Entity\NoteTypes;
use App\Note\Entity\StockDay;
use InvalidArgumentException;

use function array_map;

/**
 * The stock report (#191): the `stock_days` view, read through a read-only
 * entity type, and the stock by month, one report over `stock_items` with no
 * view (#356).
 */
final readonly class StockReportRepository
{
    /**
     * The `stock_days` view: per day, how many items came in and their worth.
     */
    private EntityType $entityType;

    /**
     * The `stock_items` table.
     */
    private EntityType $stockItems;

    /**
     * @param EntityStore $entityStore The entity store.
     * @param NoteTypes   $noteTypes   The module's entity types, `stock_items` among them.
     *
     * @throws InvalidArgumentException When the type is declared wrongly.
     */
    public function __construct(
        private EntityStore $entityStore,
        NoteTypes $noteTypes,
    ) {
        $this->stockItems = $noteTypes->stockItems();
        $this->entityType = new EntityType('stock_days', 'added_on', [
            new Field('items', FieldType::Integer),
            new Field('worth', FieldType::Numeric),
        ], true);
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
        $entityQuery = $this->entityStore->query($this->entityType);

        if ($day !== '') {
            $entityQuery->where('added_on', $day);
        }

        $rows = $entityQuery->orderByDescending('added_on')->limit($count)->rows()->all();

        return array_map(
            static fn (Row $row): StockDay => new StockDay($row->string('added_on'), $row->int('items'), $row->string('worth')),
            $rows,
        );
    }

    /**
     * @param string $day One day, `YYYY-MM-DD`; empty for every item.
     *
     * @throws QueryException           When the query fails.
     * @throws InvalidArgumentException When a constructed value is invalid.
     *
     * @return list<string> Per month the stock came in, earliest first: its items, its certified items and their worth.
     */
    public function months(string $day): array
    {
        $entityQuery = $this->entityStore->query($this->stockItems);

        if ($day !== '') {
            $entityQuery->where('added_on', $day);
        }

        $rows = $entityQuery->totals()->report([new Grouping('month', 'added_on', DateBucket::Month)], [
            new Aggregate('items', AggregateFunction::Count),
            new Aggregate('certified', AggregateFunction::Count, '', [new Condition('certified', true)]),
            new Aggregate('worth', AggregateFunction::Sum, 'price'),
        ]);

        return array_map(
            static fn (Row $row): string => $row->string('month') . ': ' . $row->int('items') . ' items, '
                . $row->int('certified') . ' certified, $' . $row->string('worth'),
            $rows->all(),
        );
    }
}
