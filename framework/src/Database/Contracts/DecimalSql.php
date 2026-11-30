<?php

declare(strict_types=1);

namespace AIC\Database\Contracts;

/**
 * The decimal forms databases write differently (#371, #374): a decimal as a
 * number to compare, as it reads, and an aggregate over decimals that keeps
 * their digits after the point, as Postgres's numeric does.
 */
interface DecimalSql
{
    /**
     * @param string $sql A decimal column or a bound mark.
     *
     * @return string It as a number to compare and order.
     */
    public function number(string $sql): string;

    /**
     * @param string $column A decimal column.
     *
     * @return string It as a query reads it into a row: its exact decimal text.
     */
    public function read(string $column): string;

    /**
     * @param string $function `sum`, `min` or `max`.
     * @param string $column   A decimal column.
     * @param string $filter   The aggregate's ` FILTER (WHERE …)`, or empty.
     *
     * @return string The aggregate over the column's rows, as many digits after the point as its widest value has;
     *                null where it reads no row.
     */
    public function total(string $function, string $column, string $filter): string;
}
