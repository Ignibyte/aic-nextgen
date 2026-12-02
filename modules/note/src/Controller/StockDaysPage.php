<?php

declare(strict_types=1);

namespace App\Note\Controller;

use AIC\Controller\Application\PageDocuments;
use AIC\Controller\Contracts\Page;
use AIC\Controller\Contracts\PageResponse;
use AIC\Database\Contracts\QueryException;
use AIC\Http\Application\RequestInputs;
use App\Generated\ThemeLayoutName;
use App\Note\Service\StockDaysView;
use LogicException;
use Override;
use Psr\Http\Message\ServerRequestInterface;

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
     * @param PageDocuments $pageDocuments Makes the page.
     * @param StockDaysView $stockDaysView The report's parts.
     * @param RequestInputs $requestInputs Reads the request's values.
     */
    public function __construct(
        private PageDocuments $pageDocuments,
        private StockDaysView $stockDaysView,
        private RequestInputs $requestInputs,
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
        $components = $this->stockDaysView->components($this->requestInputs->read($serverRequest));

        return $this->pageDocuments->content($components, 200, 'Stock by day', ThemeLayoutName::Focus);
    }
}
