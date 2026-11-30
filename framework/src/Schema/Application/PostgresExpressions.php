<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Schema\Contracts\Expressions;
use AIC\Schema\Contracts\Term;
use Override;

/**
 * The Expressions a SchemaPlan hands a migration on Postgres (#310): the
 * shared terms and predicates (`CommonExpressions`) and Postgres's own
 * spellings. With `SqliteExpressions` (#370), the classes that make a Term or a
 * Predicate (gate:8, `aic.schemaExpression`).
 */
final readonly class PostgresExpressions implements Expressions
{
    use CommonExpressions;
    use PostgresFunctions;

    /**
     * @param Term $term A text term.
     *
     * @return Term Its length, in characters.
     */
    #[Override]
    public function length(Term $term): Term
    {
        return new Term('char_length(' . $term->sql . ')', $term->columns);
    }
}
