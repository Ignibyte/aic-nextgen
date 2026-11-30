<?php

declare(strict_types=1);

namespace AIC\Schema\Contracts;

/**
 * A column type's name in one database's DDL (#370), with what that database
 * writes beside it: Postgres's identity and uuid default, SQLite's random one.
 */
interface TypeNames
{
    /**
     * @param ColumnType $columnType A column's type.
     *
     * @return string Its name in the DDL, with any default its logical type brings.
     */
    public function name(ColumnType $columnType): string;
}
