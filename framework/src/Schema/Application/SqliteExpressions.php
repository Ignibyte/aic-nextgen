<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Schema\Contracts\Expressions;
use AIC\Schema\Contracts\Term;
use InvalidArgumentException;
use Override;

/**
 * The Expressions a SchemaPlan hands a migration on SQLite (#370): the shared
 * terms and predicates (`CommonExpressions`) and SQLite's own spellings. With
 * `PostgresExpressions`, the classes that make a Term or a Predicate (gate:8,
 * `aic.schemaExpression`).
 */
final readonly class SqliteExpressions implements Expressions
{
    use CommonExpressions;
    use SqliteFunctions;

    /**
     * @param Term $term A text term.
     *
     * @return Term Its length, in characters.
     */
    #[Override]
    public function length(Term $term): Term
    {
        return new Term('length(' . $term->sql . ')', $term->columns);
    }

    /**
     * @param int $value A whole number.
     *
     * @return Term It, cast to INTEGER (#386): a bare literal has no affinity, so against a numeric column SQLite keeps
     *              as TEXT it would compare as text; the cast's INTEGER affinity compares as numbers.
     */
    #[Override]
    public function integer(int $value): Term
    {
        return new Term('(CAST(' . $value . ' AS INTEGER))', []);
    }

    /**
     * @param string $value An exact decimal, such as `0.01` or `-12`.
     *
     * @throws InvalidArgumentException When it is not a decimal.
     *
     * @return Term It, cast to NUMERIC, for the same reason as `integer()` (#386).
     */
    #[Override]
    public function decimal(string $value): Term
    {
        return new Term('(CAST(' . $this->decimalLiteral($value) . ' AS NUMERIC))', []);
    }
}
