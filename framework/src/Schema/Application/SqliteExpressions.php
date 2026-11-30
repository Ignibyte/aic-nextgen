<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Schema\Contracts\Expressions;
use AIC\Schema\Contracts\Term;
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
}
