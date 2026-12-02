<?php

declare(strict_types=1);

namespace AIC\Http\Application;

use AIC\Http\Domain\InputValues;
use Psr\Http\Message\ServerRequestInterface;

use function is_array;
use function is_string;
use function strtoupper;

/**
 * Reads a request once into `InputValues` (#387): the controller's one call,
 * so its Forms and Services take values. Only text values are kept (a nested
 * query or posted array reads as missing).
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

        return new InputValues(
            strtoupper($serverRequest->getMethod()),
            $uri->getPath(),
            $uri->getQuery(),
            self::texts($serverRequest, 'route'),
            self::texts($serverRequest, 'query'),
            self::texts($serverRequest, 'posted'),
        );
    }

    /**
     * @param ServerRequestInterface $serverRequest The request.
     * @param string                 $source        `route` (its attributes), `query` or `posted` (its parsed body).
     *
     * @return array<string, string> That source's text values, by name.
     */
    private static function texts(ServerRequestInterface $serverRequest, string $source): array
    {
        $body = $serverRequest->getParsedBody();
        $values = match ($source) {
            'query' => $serverRequest->getQueryParams(),
            'posted' => is_array($body) ? $body : [],
            default => $serverRequest->getAttributes(),
        };
        $texts = [];

        foreach ($values as $name => $value) {
            if (!is_string($value)) {
                continue;
            }

            $texts[(string) $name] = $value;
        }

        return $texts;
    }
}
