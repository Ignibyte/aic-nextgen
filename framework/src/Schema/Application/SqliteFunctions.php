<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Schema\Contracts\Predicate;
use AIC\Schema\Contracts\Term;
use InvalidArgumentException;
use Override;

use function count;
use function implode;

/**
 * SQLite's spelling of `Functions` (#370), in a trait `SqliteExpressions`
 * takes: json1's `json_type()` and `json_array_length()`, and `REGEXP`
 * through the `regexp()` AIC registers on its SQLite connections. `jsonKind`
 * agrees with Postgres on `object` and `array`; scalars are named differently.
 */
trait SqliteFunctions
{
    use CommonFunctions;

    /**
     * @param Term $term A text term.
     *
     * @return Term `trim(…)`.
     */
    #[Override]
    public function trim(Term $term): Term
    {
        return new Term('trim(' . $term->sql . ')', $term->columns);
    }

    /**
     * @param list<Term> $terms One or more terms.
     *
     * @throws InvalidArgumentException When there are none.
     *
     * @return Term `((… IS NOT NULL) + …)`, how many are not null.
     */
    #[Override]
    public function countPresent(array $terms): Term
    {
        if (count($terms) < 1) {
            throw new InvalidArgumentException('countPresent() takes 1 or more terms.');
        }

        $present = [];
        $columns = [];

        foreach ($terms as $term) {
            $present[] = '(' . $term->sql . ' IS NOT NULL)';
            $columns[] = $term->columns;
        }

        return new Term('(' . implode(' + ', $present) . ')', (new ExpressionParts())->columns($columns));
    }

    /**
     * @param Term $term A JSON term.
     *
     * @return Term `json_type(…)`.
     */
    #[Override]
    public function jsonKind(Term $term): Term
    {
        return new Term('json_type(' . $term->sql . ')', $term->columns);
    }

    /**
     * @param Term $term A JSON array.
     *
     * @return Term `json_array_length(…)`.
     */
    #[Override]
    public function jsonLength(Term $term): Term
    {
        return new Term('json_array_length(' . $term->sql . ')', $term->columns);
    }

    /**
     * @param Term   $term    A text term.
     * @param string $pattern A regular expression, matched as PCRE over UTF-8.
     *
     * @throws InvalidArgumentException When the pattern holds a NUL byte.
     *
     * @return Predicate `(… REGEXP 'pattern')`, through the `regexp()` every SQLite connection AIC opens registers.
     */
    #[Override]
    public function matches(Term $term, string $pattern): Predicate
    {
        return new Predicate('(' . $term->sql . ' REGEXP ' . $this->text($pattern)->sql . ')', $term->columns);
    }
}
