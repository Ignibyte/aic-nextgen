<?php

declare(strict_types=1);

namespace App\Note\Service;

use AIC\Clock\Application\ClockDates;
use AIC\Component\Contracts\Component;
use AIC\Component\Domain\Heading;
use AIC\Component\Domain\Paragraph;
use AIC\Database\Contracts\QueryException;
use AIC\Http\Domain\InputValues;
use App\Note\Entity\StockDay;
use App\Note\Repository\StockMonthRepository;
use App\Note\Repository\StockReportRepository;
use App\Note\Repository\StockRepository;
use App\Theme\Components\LineList\LineList;
use LogicException;

use function array_map;
use function preg_match;

/**
 * The stock report's parts (#191): the latest days stock came in (or the one
 * `day` asks for, so the report needs nothing of the stock list's, #192), what
 * those items are worth, their average price (#209) and their units (#211) by
 * whether they are certified, the last twelve months (#356, #357), and how many
 * arrived today by the clock (#355). It takes the request's values (#387).
 */
final readonly class StockDaysView
{
    /**
     * @param StockRepository       $stockRepository       The stock, for its worth, average price and units.
     * @param StockReportRepository $stockReportRepository The report's days.
     * @param StockMonthRepository  $stockMonthRepository  The last twelve months.
     * @param ClockDates            $clockDates            Today, for the items that arrived today.
     */
    public function __construct(
        private StockRepository $stockRepository,
        private StockReportRepository $stockReportRepository,
        private StockMonthRepository $stockMonthRepository,
        private ClockDates $clockDates,
    ) {
    }

    /**
     * @param InputValues $inputValues The request's values: an optional `day` (`YYYY-MM-DD`).
     *
     * @throws QueryException When the report cannot be read.
     * @throws LogicException When a constructed value is invalid.
     *
     * @return list<Component> The report's parts.
     */
    public function components(InputValues $inputValues): array
    {
        $day = self::day($inputValues->query('day'));
        $worth = $this->stockRepository->worthByCertification($day);
        $average = $this->stockRepository->averagePriceByCertification($day);
        $units = $this->stockRepository->unitsByCertification($day);
        $days = array_map(static fn (StockDay $stockDay): string => $stockDay->line(), $this->stockReportRepository->days(10, $day));

        return [
            new Heading('Stock by day'),
            new LineList('stock-days', $days, 'Nothing in stock yet.'),
            new LineList('stock-months', $this->stockMonthRepository->months($day, $this->clockDates->today()), 'No month yet.'),
            new Paragraph('Certified: $' . ($worth['true'] ?? '0') . '; not certified: $' . ($worth['false'] ?? '0') . '.', 'stock-worth'),
            new Paragraph(
                'Average price, certified: $' . ($average['true'] ?? '0') . '; not certified: $' . ($average['false'] ?? '0') . '.',
                'stock-average',
            ),
            new Paragraph(
                'Units, certified: ' . ($units['true'] ?? '0') . '; not certified: ' . ($units['false'] ?? '0') . '.',
                'stock-units',
            ),
            new Paragraph('Arrived today: ' . $this->stockRepository->addedOn($this->clockDates->today()) . '.', 'stock-today'),
        ];
    }

    /**
     * @param string $day A day as sent.
     *
     * @return string It when it is `YYYY-MM-DD`; empty otherwise, for the latest days.
     */
    private static function day(string $day): string
    {
        return preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $day) === 1
            ? $day
            : '';
    }
}
