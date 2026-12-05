<?php

declare(strict_types=1);

namespace App\Ledger\Controller;

use AIC\Component\Application\HtmlSanitizer;
use AIC\Component\Domain\CodeBlock;
use AIC\Controller\Application\PageDocuments;
use AIC\Controller\Contracts\Page;
use AIC\Controller\Contracts\PageResponse;
use AIC\Form\Application\FormTokens;
use AIC\Http\Application\RequestInputs;
use App\Ledger\Form\SanitizeForm;
use App\Theme\Components\Prose\ProseBuilder;
use LogicException;
use Override;
use Psr\Http\Message\ServerRequestInterface;

/**
 * GET and POST /ledger/sanitize (#337): HTML a visitor wrote, from the form
 * or `?html=`, shown as `HtmlSanitizer` makes it, through the theme's Prose,
 * and as the markup it sends; each of several snippets sent as `html[]`
 * in turn (#399).
 */
final readonly class LedgerSanitizePage implements Page
{
    /**
     * @param PageDocuments $pageDocuments Makes the page.
     * @param HtmlSanitizer $htmlSanitizer Makes the markup safe.
     * @param SanitizeForm  $sanitizeForm  The form.
     * @param ProseBuilder  $proseBuilder  Shows the sanitized markup.
     * @param FormTokens    $formTokens    The visitor's CSRF token, for the form.
     * @param RequestInputs $requestInputs Reads the request's values.
     */
    public function __construct(
        private PageDocuments $pageDocuments,
        private HtmlSanitizer $htmlSanitizer,
        private SanitizeForm $sanitizeForm,
        private ProseBuilder $proseBuilder,
        private FormTokens $formTokens,
        private RequestInputs $requestInputs,
    ) {
    }

    /**
     * @param ServerRequestInterface $serverRequest The GET, perhaps with `html`, or the form's POST.
     *
     * @throws LogicException When the request carries no session, or a constructed value is invalid.
     *
     * @return PageResponse The page.
     */
    #[Override]
    public function page(ServerRequestInterface $serverRequest): PageResponse
    {
        $inputValues = $this->requestInputs->read($serverRequest);
        $posted = $inputValues->method === 'POST';
        $html = $posted
            ? $inputValues->posted('html')
            : $inputValues->query('html');
        $snippets = $posted
            ? $inputValues->postedList('html')
            : $inputValues->queryList('html');
        $components = [$this->sanitizeForm->form($this->formTokens->guard($serverRequest), $html)];

        foreach ($snippets === [] ? [$html] : $snippets as $snippet) {
            $sanitizedHtml = $this->htmlSanitizer->sanitize($snippet);
            $components[] = $this->proseBuilder->prose($sanitizedHtml);
            $components[] = new CodeBlock($sanitizedHtml->markup);
        }

        return $this->pageDocuments->content($components, 200, 'Ledger sanitize');
    }
}
