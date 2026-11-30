<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Schema\Contracts\IndexMethod;
use AIC\Schema\Domain\ColumnGroup;
use AIC\Schema\Domain\Constraints;
use AIC\Schema\Domain\Identifier;
use AIC\Schema\Domain\MethodIndex;
use InvalidArgumentException;

use function array_filter;
use function array_map;
use function array_merge;
use function array_values;
use function implode;
use function in_array;

/**
 * SQLite's indexes (#370): B-tree only. The ordered and partial ones as
 * `IndexDdl` writes them; a Hash or BRIN index as a B-tree; no GIN, GiST,
 * trigram or JSON-path index, which serve forms SQLite refuses or scans; and
 * a unique an alteration adds, or a nulls-equal one, as a unique index.
 */
final readonly class SqliteIndexDdl
{
    /**
     * @param Identifier  $identifier  The table.
     * @param Constraints $constraints Its constraints.
     *
     * @throws InvalidArgumentException When an index name would be too long.
     *
     * @return list<string> A `CREATE INDEX` for each index SQLite has a use for.
     */
    public function indexes(Identifier $identifier, Constraints $constraints): array
    {
        $btrees = [];

        foreach ($constraints->methodIndexes as $methodIndex) {
            if (!$methodIndex instanceof MethodIndex) {
                continue;
            }

            if (!in_array($methodIndex->indexMethod, [IndexMethod::Hash, IndexMethod::Brin], true)) {
                continue;
            }

            $btrees[] = 'CREATE INDEX ' . $methodIndex->indexName($identifier)->value . ' ON ' . $identifier->value
                . ' (' . implode(', ', $methodIndex->columnGroup->columns) . ')';
        }

        $ordered = new Constraints([], $constraints->indexes, [], [], $constraints->partialIndexes, []);

        return array_merge((new IndexDdl())->indexes($identifier, $ordered), $btrees);
    }

    /**
     * @param Identifier   $identifier The table.
     * @param list<object> $uniques    Uniques an alteration adds, or a table's nulls-equal ones (#344).
     *
     * @throws InvalidArgumentException When an index name would be too long.
     *
     * @return list<string> A `CREATE UNIQUE INDEX` for each: a unique index holds the same rows. A nulls-equal one
     *                      indexes each column as `ifnull(column, x'00')`: a blob equals no text or number, so every
     *                      null stands for one value.
     */
    public function uniques(Identifier $identifier, array $uniques): array
    {
        $statements = [];

        foreach ($uniques as $unique) {
            if (!$unique instanceof ColumnGroup) {
                continue;
            }

            $columns = $unique->nullsEqual
                ? array_map(static fn (string $column): string => 'ifnull(' . $column . ", x'00')", $unique->columns)
                : $unique->columns;
            $name = new Identifier($identifier->value . '_' . implode('_', $unique->columns) . '_key');
            $statements[] = 'CREATE UNIQUE INDEX ' . $name->value . ' ON ' . $identifier->value
                . ' (' . implode(', ', $columns) . ')';
        }

        return $statements;
    }

    /**
     * @param Constraints $constraints A table's constraints.
     * @param bool        $nullsEqual  Which uniques to keep: the nulls-equal ones, or the rest.
     *
     * @return list<object> Those uniques.
     */
    public function uniquesWhere(Constraints $constraints, bool $nullsEqual): array
    {
        return array_values(array_filter(
            $constraints->uniques,
            static fn (object $unique): bool => ($unique instanceof ColumnGroup && $unique->nullsEqual) === $nullsEqual,
        ));
    }
}
