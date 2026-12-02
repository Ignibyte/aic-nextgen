<?php

declare(strict_types=1);

namespace App\Note\Controller;

use AIC\Controller\Contracts\Api;
use AIC\Controller\Contracts\ApiResponse;
use AIC\Controller\Domain\XmlResponse;
use AIC\Database\Contracts\QueryException;
use AIC\Http\Application\RequestInputs;
use App\Note\Form\StockQueries;
use App\Note\Service\StockFeed;
use InvalidArgumentException;
use Override;
use Psr\Http\Message\ServerRequestInterface;

/**
 * GET /stock.xml (#233): every stock item the query matches as an XML feed,
 * the list `/stock.csv` downloads, for a site that reads listings. It carries
 * its ETag, so the site revalidates with If-None-Match and gets 304 (#269).
 */
final readonly class StockXml implements Api
{
    /**
     * @param StockQueries  $stockQueries  Reads the query.
     * @param StockFeed     $stockFeed     Builds the feed.
     * @param RequestInputs $requestInputs Reads the request's values.
     */
    public function __construct(
        private StockQueries $stockQueries,
        private StockFeed $stockFeed,
        private RequestInputs $requestInputs,
    ) {
    }

    /**
     * @param ServerRequestInterface $serverRequest The request: its search and price filters.
     *
     * @throws QueryException           When the query fails.
     * @throws InvalidArgumentException When a constructed value is invalid.
     *
     * @return ApiResponse The feed, as XML.
     */
    #[Override]
    public function api(ServerRequestInterface $serverRequest): ApiResponse
    {
        $stockQuery = $this->stockQueries->query($this->requestInputs->read($serverRequest));

        return new XmlResponse($this->stockFeed->document($stockQuery), 200, $serverRequest);
    }
}
