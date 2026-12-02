<?php

declare(strict_types=1);

namespace App\Note\Controller;

use AIC\Controller\Application\PageDocuments;
use AIC\Controller\Contracts\Page;
use AIC\Controller\Contracts\PageResponse;
use AIC\Controller\Contracts\SignalPatch;
use AIC\Controller\Domain\PageUnchanged;
use AIC\Database\Contracts\QueryException;
use AIC\Form\Application\FormTokens;
use AIC\Form\Exception\InvalidEnvelope;
use AIC\Http\Application\RequestInputs;
use AIC\Tessera\Application\TesseraProps;
use App\Generated\ThemeLayoutName;
use App\Note\Service\StockPageView;
use JsonException;
use LogicException;
use Override;
use Psr\Http\Message\ServerRequestInterface;

/**
 * GET /stock (#65): every stock item, the latest in full, and the form that
 * adds one. Its date, price and certified flag come back through the entity
 * layer as a date, a numeric and a boolean column. The list is the component
 * `content/stock-list`, which a Tessera link refreshes alone (#70). It reads
 * nothing itself: the list and the totals read their items when they are
 * rendered, so a refresh of the list alone does not add up the totals (#192).
 */
final readonly class StockPage implements Page
{
    /**
     * @param PageDocuments $pageDocuments Makes the page.
     * @param StockPageView $stockPageView The page's content.
     * @param FormTokens    $formTokens    The visitor's CSRF token, for the form.
     * @param RequestInputs $requestInputs Reads the request's values.
     * @param TesseraProps  $tesseraProps  Reads the list's props, verified.
     */
    public function __construct(
        private PageDocuments $pageDocuments,
        private StockPageView $stockPageView,
        private FormTokens $formTokens,
        private RequestInputs $requestInputs,
        private TesseraProps $tesseraProps,
    ) {
    }

    /**
     * @param ServerRequestInterface $serverRequest The request, with its session, an optional `limit`, `q`,
     *                                              `min_price` and `page`, and maybe the list's props.
     *
     * @throws QueryException When the list's items cannot be counted.
     * @throws JsonException  When the list's props cannot be sealed.
     * @throws LogicException When the required application state is unavailable.
     *
     * @return PageResponse The page, its fragment answer setting the list's `stockRefreshed` (#260); 204 for a
     *                      poll of the list when nothing changed (#193); 400 when the list's props were altered.
     */
    #[Override]
    public function page(ServerRequestInterface $serverRequest): PageResponse
    {
        $inputValues = $this->requestInputs->read($serverRequest);
        $stockQuery = $this->stockPageView->query($inputValues);
        $version = $this->stockPageView->version($stockQuery);

        try {
            if ($this->tesseraProps->unchanged($serverRequest, StockPageView::TARGET, $version)) {
                return new PageUnchanged();
            }

            $props = $this->tesseraProps->forTarget($serverRequest, StockPageView::TARGET);
            $guardFields = $this->formTokens->guard($serverRequest);
            $components = $this->stockPageView->content($props, $inputValues, $stockQuery, $version, $guardFields);
        } catch (InvalidEnvelope) {
            return $this->pageDocuments->content($this->stockPageView->refused(), 400, 'Stock', ThemeLayoutName::Focus);
        }

        return $this->pageDocuments->content($components, 200, 'Stock', ThemeLayoutName::Focus)
            ->prefetchable()
            ->withSignalPatch(new SignalPatch(StockPageView::TARGET, '{"stockRefreshed":true}'));
    }
}
