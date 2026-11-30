<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Schema\Contracts\Predicate;
use AIC\Schema\Contracts\Term;
use InvalidArgumentException;
use Override;

use function array_map;
use function count;
use function implode;

/**
 * The `Functions` (#344) Postgres and SQLite spell alike (#370): `round`,
 * `coalesce` and `truth`, in a trait their expression classes take, so each
 * stays one of the classes that make these terms.
 */
trait CommonFunctions
{
    /**
     * @param Term $term   A numeric term.
     * @param int  $places How many decimal places to keep, from 0.
     *
     * @throws InvalidArgumentException When the places are below 0.
     *
     * @return Term `round(…, places)`.
     */
    #[Override]
    public function round(Term $term, int $places): Term
    {
        if ($places < 0) {
            throw new InvalidArgumentException('A number is rounded to 0 places or more, not ' . $places . '.');
        }

        return new Term('round(' . $term->sql . ', ' . $places . ')', $term->columns);
    }

    /**
     * @param list<Term> $terms Two or more terms.
     *
     * @throws InvalidArgumentException When there are fewer than two.
     *
     * @return Term `coalesce(…)`.
     */
    #[Override]
    public function coalesce(array $terms): Term
    {
        return $this->called('coalesce', $terms, 2);
    }

    /**
     * @param Predicate $predicate A predicate.
     *
     * @return Term It, in parentheses as every predicate is.
     */
    #[Override]
    public function truth(Predicate $predicate): Term
    {
        return new Term($predicate->sql, $predicate->columns);
    }

    /**
     * @param string     $function A function that takes a list of terms.
     * @param list<Term> $terms    The terms.
     * @param int        $least    How many it takes at least.
     *
     * @throws InvalidArgumentException When there are fewer.
     *
     * @return Term The call.
     */
    private function called(string $function, array $terms, int $least): Term
    {
        if (count($terms) < $least) {
            throw new InvalidArgumentException($function . '() takes ' . $least . ' or more terms.');
        }

        $sql = array_map(static fn (Term $term): string => $term->sql, $terms);
        $columns = array_map(static fn (Term $term): array => $term->columns, $terms);

        return new Term($function . '(' . implode(', ', $sql) . ')', (new ExpressionParts())->columns($columns));
    }
}
