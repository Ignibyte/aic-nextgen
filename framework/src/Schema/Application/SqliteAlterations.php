<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Schema\Contracts\LogicalType;
use AIC\Schema\Contracts\Term;
use AIC\Schema\Domain\Alteration;
use AIC\Schema\Domain\Column;
use AIC\Schema\Domain\Constraints;
use AIC\Schema\Domain\Ddl;
use AIC\Schema\Domain\Retype;
use InvalidArgumentException;

use function array_map;
use function array_merge;

/**
 * SQLite's statements for an alteration (#370): columns added in place, a
 * type change's `using` copied only where the table holds rows (its TEXT or
 * INTEGER storage stays), and a foreign key or check added by rebuilding the
 * table (`SqliteRebuild`), since SQLite adds no constraint to a table.
 */
final readonly class SqliteAlterations
{
    /**
     * @param Alteration $alteration Changes to an existing table.
     *
     * @throws InvalidArgumentException When it adds a generated column, changes a column to an INTEGER or BOOLEAN
     *                                  type, or a name would be too long.
     *
     * @return list<string> An `ALTER TABLE ... ADD COLUMN` for each column added, each type change's marked `UPDATE`,
     *                      a marked rebuild for each foreign key or check, then a unique index for each unique and a
     *                      `CREATE INDEX` for each index.
     */
    public function statements(Alteration $alteration): array
    {
        $table = $alteration->table->value;
        $constraints = $alteration->constraints;
        $added = new Constraints([], [], $constraints->foreignKeys, $constraints->checks, [], []);
        $rebuilds = array_map(
            static fn (string $clause): string => Ddl::REBUILD . $table . "\n" . $clause,
            (new ClauseDdl())->clauses($alteration->table, $added),
        );
        $sqliteIndexDdl = new SqliteIndexDdl();

        return array_merge(
            $this->columns($table, $alteration->added),
            $this->retypes($table, $alteration->retyped),
            $rebuilds,
            $sqliteIndexDdl->uniques($alteration->table, $constraints->uniques),
            $sqliteIndexDdl->indexes($alteration->table, $constraints),
        );
    }

    /**
     * @param string       $table The table.
     * @param list<object> $added The columns added.
     *
     * @throws InvalidArgumentException When one is a stored generated column, which SQLite adds to no table.
     *
     * @return list<string> An `ALTER TABLE ... ADD COLUMN` for each, an identity's marked rebuild.
     */
    private function columns(string $table, array $added): array
    {
        $statements = [];

        foreach ($added as $column) {
            if (!($column instanceof Column)) {
                continue;
            }

            $statements[] = $this->column($table, $column);
        }

        return $statements;
    }

    /**
     * @param string $table  The table.
     * @param Column $column A column added.
     *
     * @throws InvalidArgumentException When it is a stored generated column, which SQLite adds to no table.
     *
     * @return string Its `ALTER TABLE ... ADD COLUMN`, or for an identity the marked rebuild that makes it the key.
     */
    private function column(string $table, Column $column): string
    {
        if ($column->type->logicalType === LogicalType::BigIdentity) {
            return Ddl::IDENTITY . $table . "\n" . $column->name->value;
        }

        if ($column->type->generatedAs instanceof Term) {
            throw new InvalidArgumentException('SQLite cannot add the generated column ' . $column->name->value . ' to ' . $table . '.');
        }

        return 'ALTER TABLE ' . $table . ' ADD COLUMN ' . (new ColumnDdl(new SqliteTypeNames()))->definition($column);
    }

    /**
     * @param string       $table   The table.
     * @param list<object> $retyped Retypes, in order.
     *
     * @throws InvalidArgumentException When one changes a column to an INTEGER or BOOLEAN type.
     *
     * @return list<string> For each with a `using`, its UPDATE, marked to run only where the table holds rows.
     */
    private function retypes(string $table, array $retyped): array
    {
        $statements = [];

        foreach ($retyped as $retype) {
            if (!($retype instanceof Retype)) {
                continue;
            }

            $this->refuseAffinity($table, $retype);

            if ($retype->using === '') {
                continue;
            }

            $update = 'UPDATE ' . $table . ' SET ' . $retype->column->value . ' = ' . $retype->using;
            $statements[] = Ddl::WHEN_ROWS . $table . "\n" . $update;
        }

        return $statements;
    }

    /**
     * @param string $table  The table.
     * @param Retype $retype A type change.
     *
     * @throws InvalidArgumentException When it changes the column to an INTEGER or BOOLEAN type: SQLite keeps a
     *                                  column as it was stored, so only a change between TEXT types holds.
     */
    private function refuseAffinity(string $table, Retype $retype): void
    {
        if ((new SqliteTypeNames())->name($retype->type) !== 'TEXT') {
            throw new InvalidArgumentException(
                'SQLite keeps ' . $table . '.' . $retype->column->value . ' as it was stored: '
                . 'it cannot change it to an INTEGER or BOOLEAN type.',
            );
        }
    }
}
