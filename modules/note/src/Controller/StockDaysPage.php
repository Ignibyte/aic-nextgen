<?php

declare(strict_types=1);

namespace App\Note\Controller;

use AIC\Clock\Application\ClockDates;
use AIC\Component\Domain\Heading;
use AIC\Component\Domain\Paragraph;
use AIC\Controller\Application\PageDocuments;
use AIC\Controller\Contracts\Page;
use AIC\Controller\Contracts\PageResponse;
use AIC\Database\Contracts\QueryException;
use App\Generated\ThemeLayoutName;
use App\Note\Entity\StockDay;
use App\Note\Repository\StockMonthRepository;
use App\Note\Repository\StockReportRepository;
use App\Note\Repository\StockRepository;
use App\Note\Service\StockReportDay;
use App\Theme\Components\LineList\LineList;
use LogicException;
use Override;
use Psr\Http\Message\ServerRequestInterface;

use function array_map;

/**
 * `GET /stock/days` (#191): the stock report, the latest days stock came in
 * (or one `day`) read from the `stock_days` view, and what those items are
 * worth, their average price (#209) and their units (#211) by whether they are
 * certified, the last twelve months from one report (#356, #357), and how many items
 * arrived today by the clock (#355).
 */
final readonly class StockDaysPage implements Page
{
    /**
     * @param PageDocuments         $pageDocuments         Makes the page.
     * @param StockRepository       $stockRepository       The stock, for its worth, average price and units.
     * @param StockReportRepository $stockReportRepository The report's days.
     * @param StockMonthRepository  $stockMonthRepository  The last twelve months.
     * @param StockReportDay        $stockReportDay        Reads the day asked for.
     * @param ClockDates            $clockDates            Today, for the items that arrived today.
     */
    public function __construct(
        private PageDocuments $pageDocuments,
        private StockRepository $stockRepository,
        private StockReportRepository $stockReportRepository,
        private StockMonthRepository $stockMonthRepository,
        private StockReportDay $stockReportDay,
        private ClockDates $clockDates,
    ) {
    }

    /**
     * @param ServerRequestInterface $serverRequest The request, with an optional `day` (`YYYY-MM-DD`).
     *
     * @throws QueryException When the report cannot be read.
     * @throws LogicException When a constructed value is invalid.
     *
     * @return PageResponse The report.
     */
    #[Override]
    public function page(ServerRequestInterface $serverRequest): PageResponse
    {
        $day = $this->stockReportDay->day($serverRequest);
        $worth = $this->stockRepository->worthByCertification($day);
        $average = $this->stockRepository->averagePriceByCertification($day);
        $units = $this->stockRepository->unitsByCertification($day);
        $days = array_map(static fn (StockDay $stockDay): string => $stockDay->line(), $this->stockReportRepository->days(10, $day));

        return $this->pageDocuments->content([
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
        ], 200, 'Stock by day', ThemeLayoutName::Focus);
    }
}
