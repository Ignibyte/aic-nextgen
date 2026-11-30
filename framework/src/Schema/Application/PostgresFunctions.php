<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Schema\Contracts\Predicate;
use AIC\Schema\Contracts\Term;
use InvalidArgumentException;
use Override;

/**
 * Postgres's spelling of `Functions` (#344), in a trait so
 * `PostgresExpressions`, which takes it, keeps its size and stays the one
 * class that makes these terms.
 */
trait PostgresFunctions
{
    use CommonFunctions;

    /**
     * @param Term $term A text term.
     *
     * @return Term `btrim(…)`.
     */
    #[Override]
    public function trim(Term $term): Term
    {
        return new Term('btrim(' . $term->sql . ')', $term->columns);
    }

    /**
     * @param list<Term> $terms One or more terms.
     *
     * @throws InvalidArgumentException When there are none.
     *
     * @return Term `num_nonnulls(…)`.
     */
    #[Override]
    public function countPresent(array $terms): Term
    {
        return $this->called('num_nonnulls', $terms, 1);
    }

    /**
     * @param Term $term A JSON term.
     *
     * @return Term `jsonb_typeof(…)`.
     */
    #[Override]
    public function jsonKind(Term $term): Term
    {
        return new Term('jsonb_typeof(' . $term->sql . ')', $term->columns);
    }

    /**
     * @param Term $term A JSON array.
     *
     * @return Term `jsonb_array_length(…)`.
     */
    #[Override]
    public function jsonLength(Term $term): Term
    {
        return new Term('jsonb_array_length(' . $term->sql . ')', $term->columns);
    }

    /**
     * @param Term   $term    A text term.
     * @param string $pattern A Postgres regular expression.
     *
     * @throws InvalidArgumentException When the pattern holds a NUL byte.
     *
     * @return Predicate `(… ~ 'pattern')`.
     */
    #[Override]
    public function matches(Term $term, string $pattern): Predicate
    {
        return new Predicate('(' . $term->sql . ' ~ ' . $this->text($pattern)->sql . ')', $term->columns);
    }
}
