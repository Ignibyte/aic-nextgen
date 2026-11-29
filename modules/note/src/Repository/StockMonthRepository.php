<?php

declare(strict_types=1);

namespace App\Note\Repository;

use AIC\Database\Contracts\QueryException;
use AIC\Database\Contracts\Row;
use AIC\Entity\Application\EntityStore;
use AIC\Entity\Application\ReportBuckets;
use AIC\Entity\Domain\Aggregate;
use AIC\Entity\Domain\AggregateFunction;
use AIC\Entity\Domain\CalendarDay;
use AIC\Entity\Domain\Condition;
use AIC\Entity\Domain\DateBucket;
use AIC\Entity\Domain\DaysBetween;
use AIC\Entity\Domain\EntityType;
use AIC\Entity\Domain\Grouping;
use App\Note\Entity\NoteTypes;
use InvalidArgumentException;

use function array_map;
use function intdiv;
use function sprintf;
use function substr;

/**
 * The stock by month (#356, #357): one report over `stock_items` for the
 * twelve months up to a day, months with no stock filled in, counting the
 * items and the certified ones, adding up their worth and averaging their
 * days in stock to that day, with no SQL view.
 */
final readonly class StockMonthRepository
{
    /**
     * The `stock_items` table.
     */
    private EntityType $entityType;

    /**
     * @param EntityStore   $entityStore   The entity store.
     * @param ReportBuckets $reportBuckets Fills the months with no stock.
     * @param NoteTypes     $noteTypes     The module's entity types, `stock_items` among them.
     */
    public function __construct(
        private EntityStore $entityStore,
        private ReportBuckets $reportBuckets,
        NoteTypes $noteTypes,
    ) {
        $this->entityType = $noteTypes->stockItems();
    }

    /**
     * @param string $day   One day the items came in, `YYYY-MM-DD`; empty for every item.
     * @param string $today The day the months run to and days in stock are counted to, `YYYY-MM-DD`.
     *
     * @throws QueryException           When the query fails.
     * @throws InvalidArgumentException When a day is malformed, or a constructed value is invalid.
     *
     * @return list<string> The twelve months up to today's, earliest first: items, certified items, worth and the
     *                      average days in stock.
     */
    public function months(string $day, string $today): array
    {
        $entityQuery = $this->entityStore->query($this->entityType);

        if ($day !== '') {
            $entityQuery->where('added_on', $day);
        }

        $rows = $entityQuery->totals()->report([new Grouping('month', 'added_on', DateBucket::Month)], [
            new Aggregate('items', AggregateFunction::Count),
            new Aggregate('certified', AggregateFunction::Count, '', [new Condition('certified', true)]),
            new Aggregate('worth', AggregateFunction::Sum, 'price'),
            new Aggregate('days', AggregateFunction::Average, new DaysBetween('added_on', new CalendarDay($today))),
        ]);
        $empty = ['items' => 0, 'certified' => 0, 'worth' => '0', 'days' => '0'];
        $month = (int) substr($today, 0, 4) * 12 + (int) substr($today, 5, 2) - 12;
        $start = sprintf('%04d-%02d-01', intdiv($month, 12), $month % 12 + 1);

        return array_map(
            static fn (Row $row): string => $row->string('month') . ': ' . $row->int('items') . ' items, '
                . $row->int('certified') . ' certified, $' . $row->string('worth') . ', ' . ($row->stringOrNull('days') ?? '0')
                . ' days in stock on average',
            $this->reportBuckets->fill($rows, 'month', DateBucket::Month, $start, $today, $empty),
        );
    }
}
