<?php

declare(strict_types=1);

namespace {namespace}\Controller;

use AIC\Component\Application\DetailParts;
use AIC\Controller\Application\PageDocuments;
use AIC\Controller\Contracts\Page;
use AIC\Controller\Contracts\PageResponse;
use AIC\Database\Contracts\QueryException;
use AIC\Http\Application\RequestInputs;
use AIC\Routing\Domain\RouteNotFoundException;
use {namespace}\Service\{stem}DetailView;
use InvalidArgumentException;
use Override;
use Psr\Http\Message\ServerRequestInterface;

/**
 * GET {route}, made by bin/aic make:detail-page (#341): one `{table}` row,
 * its fields in tabs, the one `tab` names open; 404 when there is no such row.
 */
final readonly class {stem}DetailPage implements Page
{
    /**
{pageDocParams}     */
    public function __construct(
        private PageDocuments $pageDocuments,
        private DetailParts $detailParts,
        private {stem}DetailView ${variable}DetailView,
        private RequestInputs $requestInputs = new RequestInputs(),
    ) {
    }

    /**
     * @param ServerRequestInterface $serverRequest The request, routed with the row's `id`, and its `tab`.
     *
     * @throws RouteNotFoundException   When there is no such row, which AIC answers 404.
     * @throws QueryException           When the row cannot be read.
     * @throws InvalidArgumentException When a name, the anchor or the page layout is invalid.
     *
     * @return PageResponse The page.
     */
    #[Override]
    public function page(ServerRequestInterface $serverRequest): PageResponse
    {
        $inputValues = $this->requestInputs->read($serverRequest);
        $tab = $this->detailParts->tab($inputValues, {stem}DetailView::TABS);
        $components = $this->{variable}DetailView->components($inputValues->route('id'), $tab);

        if ($components === null) {
            throw new RouteNotFoundException($inputValues->path);
        }

        return $this->pageDocuments->content($components, 200, '{title}');
    }
}
