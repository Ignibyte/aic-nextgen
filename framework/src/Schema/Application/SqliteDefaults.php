<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Schema\Contracts\Defaults;
use AIC\Schema\Contracts\Expressions;
use AIC\Schema\Contracts\Term;
use InvalidArgumentException;
use Override;

use function json_validate;

/**
 * SQLite's spelling of the common defaults (#370): the current UTC time as
 * ISO 8601 text, and a JSON document quoted as `Expressions::text()` quotes
 * it, through `json()`. With the expression classes and `PostgresDefaults`,
 * the classes that make a `Term` (gate:8, `aic.schemaExpression`).
 */
final readonly class SqliteDefaults implements Defaults
{
    /**
     * @param Expressions $expressions Quotes a text literal.
     */
    public function __construct(
        private Expressions $expressions = new SqliteExpressions(),
    ) {
    }

    /**
     * @return Term `(strftime('%Y-%m-%dT%H:%M:%fZ', 'now'))`, the form the entity layer stamps.
     */
    #[Override]
    public function now(): Term
    {
        return new Term("(strftime('%Y-%m-%dT%H:%M:%fZ', 'now'))", []);
    }

    /**
     * @param string $value A JSON document.
     *
     * @throws InvalidArgumentException When it is not JSON, or holds a NUL byte.
     *
     * @return Term `(json('…'))`.
     */
    #[Override]
    public function json(string $value): Term
    {
        if (!json_validate($value)) {
            throw new InvalidArgumentException('A JSON default must be JSON.');
        }

        return new Term('(json(' . $this->expressions->text($value)->sql . '))', []);
    }
}
