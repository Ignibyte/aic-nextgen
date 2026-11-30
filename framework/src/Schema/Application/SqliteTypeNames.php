<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Schema\Contracts\ColumnType;
use AIC\Schema\Contracts\LogicalType;
use AIC\Schema\Contracts\TypeNames;
use Override;

/**
 * SQLite's column types (#370): INTEGER for integers and identities (an
 * INTEGER primary key is the rowid, so the database numbers it), BOOLEAN,
 * and TEXT for the rest, a decimal included so it keeps its digits exactly.
 * A uuid key defaults to a random version 4 uuid made from `randomblob()`.
 */
final readonly class SqliteTypeNames implements TypeNames
{
    /**
     * A version 4 uuid: 32 random hex digits, the version nibble 4 and the
     * variant nibble one of 8, 9, a or b, in five dash-joined groups.
     */
    private const string UUID = "(lower(hex(randomblob(4)) || '-' || hex(randomblob(2)) || '-4' || substr(hex(randomblob(2)), 2) || '-'"
        . " || substr('89ab', 1 + abs(random()) % 4, 1) || substr(hex(randomblob(2)), 2) || '-' || hex(randomblob(6))))";

    /**
     * @param ColumnType $columnType A column's type.
     *
     * @return string Its SQLite name.
     */
    #[Override]
    public function name(ColumnType $columnType): string
    {
        return match ($columnType->logicalType) {
            LogicalType::BigIdentity, LogicalType::Integer, LogicalType::BigInteger => 'INTEGER',
            LogicalType::Boolean => 'BOOLEAN',
            LogicalType::UuidKey => 'TEXT DEFAULT ' . self::UUID,
            LogicalType::String, LogicalType::Text, LogicalType::TimestampTz, LogicalType::Date, LogicalType::Numeric,
            LogicalType::Uuid, LogicalType::Jsonb, LogicalType::Choice => 'TEXT',
        };
    }
}
