<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Schema\Contracts\ColumnType;
use AIC\Schema\Contracts\LogicalType;
use AIC\Schema\Contracts\TypeNames;
use Override;

/**
 * Postgres's column types (#370, out of `PostgresDdl`): a bigint identity,
 * varchar, timestamptz, numeric, boolean, uuid with `gen_random_uuid()` for a
 * key, and jsonb.
 */
final readonly class PostgresTypeNames implements TypeNames
{
    /**
     * @param ColumnType $columnType A column's type.
     *
     * @return string Its Postgres name.
     */
    #[Override]
    public function name(ColumnType $columnType): string
    {
        return match ($columnType->logicalType) {
            LogicalType::BigIdentity => 'bigint GENERATED ALWAYS AS IDENTITY',
            LogicalType::String => 'varchar(' . $columnType->length . ')',
            LogicalType::Text => 'text',
            LogicalType::TimestampTz => $columnType->scale === 6 ? 'timestamptz' : 'timestamptz(' . $columnType->scale . ')',
            LogicalType::Integer => 'integer',
            LogicalType::BigInteger => 'bigint',
            LogicalType::Date => 'date',
            LogicalType::Numeric => 'numeric(' . $columnType->length . ', ' . $columnType->scale . ')',
            LogicalType::Boolean => 'boolean',
            LogicalType::Uuid => 'uuid',
            LogicalType::UuidKey => 'uuid DEFAULT gen_random_uuid()',
            LogicalType::Jsonb => 'jsonb',
            LogicalType::Choice => 'text',
        };
    }
}
