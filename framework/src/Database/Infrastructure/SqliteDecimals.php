<?php

declare(strict_types=1);

namespace AIC\Database\Infrastructure;

use AIC\Database\Contracts\DecimalSql;
use Override;

/**
 * SQLite's decimal forms (#371): a decimal is kept as its exact text, so it
 * compares as a REAL, reads as it is, and an aggregate computes over REALs and
 * prints as many digits after the point as the widest value kept has, as
 * Postgres's numeric answers `52.00` and not `52.0`.
 */
final readonly class SqliteDecimals implements DecimalSql
{
    /**
     * @param string $sql A decimal column or mark.
     *
     * @return string `CAST(<sql> AS REAL)`.
     */
    #[Override]
    public function number(string $sql): string
    {
        return 'CAST(' . $sql . ' AS REAL)';
    }

    /**
     * @param string $column A decimal column, kept as text.
     *
     * @return string It, as kept.
     */
    #[Override]
    public function read(string $column): string
    {
        return $column;
    }

    /**
     * @param string $function `sum`, `min` or `max`.
     * @param string $column   A decimal column, kept as text.
     * @param string $filter   A ` FILTER (WHERE …)`, or empty.
     *
     * @return string `printf('%.*f', <widest scale>, <function> over REALs)`, null for no row.
     */
    #[Override]
    public function total(string $function, string $column, string $filter): string
    {
        $scale = 'max(CASE WHEN instr(' . $column . ", '.') > 0 THEN length(" . $column . ') - instr(' . $column . ", '.') ELSE 0 END)";

        return 'CASE WHEN count(' . $column . ')' . $filter . ' = 0 THEN NULL ELSE '
            . "printf('%.*f', " . $scale . $filter . ', ' . $function . '(CAST(' . $column . ' AS REAL))' . $filter . ') END';
    }
}
