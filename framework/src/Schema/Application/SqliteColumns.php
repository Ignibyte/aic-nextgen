<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Schema\Contracts\LogicalType;
use AIC\Schema\Domain\Column;
use AIC\Schema\Domain\Table;

use function array_filter;
use function array_values;
use function count;

/**
 * A SQLite table's column definitions (#371, out of `SqliteDdl`): as
 * `ColumnDdl` writes them, but an identity key as `INTEGER PRIMARY KEY
 * AUTOINCREMENT`, the rowid, never reused after a delete, as a Postgres
 * identity is not.
 */
final readonly class SqliteColumns
{
    /**
     * @param Table $table A table.
     *
     * @return list<string> Its column definitions, in order.
     */
    public function definitions(Table $table): array
    {
        $identity = $this->identityKey($table);
        $columnDdl = new ColumnDdl(new SqliteTypeNames());
        $definitions = [];

        foreach ($table->columns as $column) {
            if (!$column instanceof Column) {
                continue;
            }

            $definitions[] = $column->name->value === $identity
                ? $identity . ' INTEGER PRIMARY KEY AUTOINCREMENT'
                : $columnDdl->definition($column);
        }

        return $definitions;
    }

    /**
     * @param Table $table A table.
     *
     * @return string Its one primary key column when that is an identity; empty otherwise.
     */
    public function identityKey(Table $table): string
    {
        $key = count($table->primaryKey) === 1
            ? $table->primaryKey[0]
            : '';
        $identities = array_values(array_filter(
            $table->columns,
            static fn (object $column): bool => $column instanceof Column && $column->name->value === $key
                && $column->type->logicalType === LogicalType::BigIdentity,
        ));

        return $identities === []
            ? ''
            : $key;
    }
}
