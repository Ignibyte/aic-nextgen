<?php

declare(strict_types=1);

namespace AIC\Database\Infrastructure;

use AIC\Database\Contracts\DecimalSql;
use Override;

/**
 * Postgres's decimal forms (#371): numeric compares, reads and aggregates
 * exactly, keeping its scale.
 */
final readonly class PostgresDecimals implements DecimalSql
{
    /**
     * @param string $sql A numeric column or mark.
     *
     * @return string `CAST(<sql> AS numeric)`.
     */
    #[Override]
    public function number(string $sql): string
    {
        return 'CAST(' . $sql . ' AS numeric)';
    }

    /**
     * @param string $column A numeric column.
     *
     * @return string `CAST(<column> AS numeric)`.
     */
    #[Override]
    public function read(string $column): string
    {
        return 'CAST(' . $column . ' AS numeric)';
    }

    /**
     * @param string $function `sum`, `min` or `max`.
     * @param string $column   A numeric column.
     * @param string $filter   A ` FILTER (WHERE …)`, or empty.
     *
     * @return string `<function>(<column>)<filter>`.
     */
    #[Override]
    public function total(string $function, string $column, string $filter): string
    {
        return $function . '(' . $column . ')' . $filter;
    }
}
