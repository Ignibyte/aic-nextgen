<?php

declare(strict_types=1);

namespace AIC\Http\Application;

use AIC\Http\Domain\InputValues;
use Psr\Http\Message\ServerRequestInterface;

use function array_filter;
use function array_keys;
use function array_map;
use function array_values;
use function is_array;
use function is_string;
use function strtoupper;
use function strval;

/**
 * Reads a request once into `InputValues` (#387): the controller's one call,
 * so its Forms and Services take values. Text values are kept by name, and a
 * query or posted list's text members as a list (#399); anything nested deeper
 * reads as missing.
 */
final readonly class RequestInputs
{
    /**
     * @param ServerRequestInterface $serverRequest The request.
     *
     * @return InputValues What it brought.
     */
    public function read(ServerRequestInterface $serverRequest): InputValues
    {
        $uri = $serverRequest->getUri();
        [$queryTexts, $queryLists] = self::split($serverRequest, 'query');
        [$postedTexts, $postedLists] = self::split($serverRequest, 'posted');

        return new InputValues(
            strtoupper($serverRequest->getMethod()),
            $uri->getPath(),
            $uri->getQuery(),
            self::split($serverRequest, 'route')[0],
            $queryTexts,
            $postedTexts,
            $queryLists,
            $postedLists,
        );
    }

    /**
     * @param ServerRequestInterface $serverRequest The request.
     * @param string                 $source        `route` (its attributes), `query` or `posted` (its parsed body).
     *
     * @return array{array<string, string>, array<string, list<string>>} That source's text values by name, then its
     *                                                                   lists by name.
     */
    private static function split(ServerRequestInterface $serverRequest, string $source): array
    {
        $body = $serverRequest->getParsedBody();
        $values = match ($source) {
            'query' => $serverRequest->getQueryParams(),
            'posted' => is_array($body) ? $body : [],
            default => $serverRequest->getAttributes(),
        };
        $texts = [];
        $lists = [];

        foreach (array_keys($values) as $name) {
            if (is_string($values[$name])) {
                $texts[(string) $name] = $values[$name];
            } elseif (is_array($values[$name])) {
                $lists[(string) $name] = array_values(array_map(strval(...), array_filter($values[$name], is_string(...))));
            }
        }

        return [$texts, $lists];
    }
}
