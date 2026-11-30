<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Schema\Contracts\Term;
use AIC\Schema\Contracts\TypeNames;
use AIC\Schema\Domain\Column;
use AIC\Schema\Domain\Table;

use function implode;

/**
 * A table's column definitions (#370, out of `PostgresDdl`), alike in both
 * databases but for the type names: the type, its default (#308), NOT NULL, a
 * choice's CHECK (#307) and a generated column's expression, stored (#310).
 */
final readonly class ColumnDdl
{
    /**
     * @param TypeNames $typeNames The database's names for the column types.
     */
    public function __construct(
        private TypeNames $typeNames,
    ) {
    }

    /**
     * @param Table $table A table.
     *
     * @return list<string> Its column definitions, in order.
     */
    public function definitions(Table $table): array
    {
        $definitions = [];

        foreach ($table->columns as $column) {
            if (!($column instanceof Column)) {
                continue;
            }

            $definitions[] = $this->definition($column);
        }

        return $definitions;
    }

    /**
     * @param Column $column A column.
     *
     * @return string Its definition: its default after the type, a generated column's expression last.
     */
    public function definition(Column $column): string
    {
        $generatedAs = $column->type->generatedAs;
        $defaultTo = $column->type->defaultTo;
        $generated = $generatedAs instanceof Term
            ? ' GENERATED ALWAYS AS (' . $generatedAs->sql . ') STORED'
            : '';
        $default = $defaultTo instanceof Term
            ? ' DEFAULT ' . $defaultTo->sql
            : '';

        return $column->name->value . ' ' . $this->typeNames->name($column->type) . $default
            . ($column->nullable ? '' : ' NOT NULL') . $this->check($column) . $generated;
    }

    /**
     * @param Column $column A column.
     *
     * @return string A choice's `CHECK (column IN (...))`; empty for any other type. Each value is checked to
     *                letters, digits and `_.:-`, so it needs no escaping.
     */
    private function check(Column $column): string
    {
        $choices = $column->type->choices;

        return $choices === []
            ? ''
            : ' CHECK (' . $column->name->value . " IN ('" . implode("', '", $choices) . "'))";
    }
}
