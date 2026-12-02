<?php

declare(strict_types=1);

namespace App\Note\Service;

use AIC\Component\Contracts\Component;
use AIC\Component\Domain\GuardFields;
use AIC\Component\Domain\Heading;
use AIC\Component\Domain\Paragraph;
use AIC\Database\Contracts\QueryException;
use AIC\Http\Domain\InputValues;
use App\Note\Form\StockForm;
use App\Note\Form\StockQueries;
use App\Note\Form\StockQuery;
use InvalidArgumentException;
use JsonException;
use LogicException;

/**
 * The stock page's content (#387): what the list is asked for, what its items
 * are now, and the heading, the list's parts and the form, or the refusal; the
 * controller reads the request and wraps the answer.
 */
final readonly class StockPageView
{
    /**
     * The list's target, which the controller reads the props and the version for.
     */
    public const string TARGET = StockList::TARGET;

    /**
     * @param StockList    $stockList    The list, the component Tessera refreshes alone.
     * @param StockForm    $stockForm    The form under it.
     * @param StockQueries $stockQueries Reads what the list asks for.
     */
    public function __construct(
        private StockList $stockList,
        private StockForm $stockForm,
        private StockQueries $stockQueries,
    ) {
    }

    /**
     * @param InputValues $inputValues The request's values.
     *
     * @return StockQuery What the list is asked for.
     */
    public function query(InputValues $inputValues): StockQuery
    {
        return $this->stockQueries->query($inputValues);
    }

    /**
     * @param StockQuery $stockQuery What the list asks for.
     *
     * @throws QueryException           When the items cannot be counted.
     * @throws InvalidArgumentException When a constructed value is invalid.
     *
     * @return string What the items the list matches are now (#193).
     */
    public function version(StockQuery $stockQuery): string
    {
        return $this->stockList->version($stockQuery);
    }

    /**
     * @param array<string, string> $props       The list's props the request carried, verified; empty for none.
     * @param InputValues           $inputValues The request's values.
     * @param StockQuery            $stockQuery  What the list asks for.
     * @param string                $version     What its items are now.
     * @param GuardFields           $guardFields The form's CSRF token and honeypot.
     *
     * @throws JsonException  When the props cannot be sealed.
     * @throws LogicException When a constructed value or argument is invalid, or the form cannot be built.
     *
     * @return list<Component> The page's content: its heading, the list's parts and the form.
     */
    public function content(
        array $props,
        InputValues $inputValues,
        StockQuery $stockQuery,
        string $version,
        GuardFields $guardFields,
    ): array {
        return [
            new Heading('Stock'),
            ...$this->stockList->parts($props, $inputValues, $stockQuery, $version),
            $this->stockForm->blank($guardFields),
        ];
    }

    /**
     * @throws InvalidArgumentException When a constructed value is invalid.
     *
     * @return list<Component> The content of the 400 page for a list whose props were altered.
     */
    public function refused(): array
    {
        return [new Paragraph('The list could not be refreshed. Reload the page.', '')];
    }
}
