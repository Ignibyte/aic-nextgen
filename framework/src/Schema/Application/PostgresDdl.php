<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Schema\Domain\Alteration;
use AIC\Schema\Domain\Column;
use AIC\Schema\Domain\Ddl;
use AIC\Schema\Domain\Identifier;
use AIC\Schema\Domain\Retype;
use AIC\Schema\Domain\Table;
use AIC\Schema\Domain\TableGuard;
use AIC\Schema\Domain\View;
use InvalidArgumentException;
use Override;

use function array_merge;
use function implode;

/**
 * Postgres DDL for the schema AST (#310): column definitions through
 * `ColumnDdl` and `PostgresTypeNames`, constraints and indexes through
 * `ClauseDdl` and `IndexDdl`, guards through `PostgresGuardDdl`.
 */
final readonly class PostgresDdl implements Ddl
{
    /**
     * @param Identifier $identifier An extension's name.
     *
     * @return list<string> Its `CREATE EXTENSION IF NOT EXISTS`.
     */
    #[Override]
    public function createExtension(Identifier $identifier): array
    {
        return ['CREATE EXTENSION IF NOT EXISTS ' . $identifier->value];
    }

    /**
     * @param View $view A view to create, or to drop when it has no SELECT (#358).
     *
     * @return list<string> Its `CREATE OR REPLACE VIEW`, or its `DROP VIEW IF EXISTS`.
     */
    #[Override]
    public function view(View $view): array
    {
        return [
            $view->select === null
                ? 'DROP VIEW IF EXISTS ' . $view->identifier->value
                : 'CREATE OR REPLACE VIEW ' . $view->identifier->value . ' AS ' . $view->select,
        ];
    }

    /**
     * @param Table $table A table.
     *
     * @throws InvalidArgumentException When a check's name would be longer than an identifier may be.
     *
     * @return string Its `CREATE TABLE`, with its primary key, unique constraints, foreign keys and checks.
     */
    #[Override]
    public function createTable(Table $table): string
    {
        $definitions = (new ColumnDdl(new PostgresTypeNames()))->definitions($table);

        if ($table->primaryKey !== []) {
            $definitions[] = 'PRIMARY KEY (' . implode(', ', $table->primaryKey) . ')';
        }

        $definitions = array_merge($definitions, (new ClauseDdl())->clauses($table->name, $table->constraints));

        $create = $table->unlogged
            ? 'CREATE UNLOGGED TABLE '
            : 'CREATE TABLE ';

        return $create . $table->name->value . ' (' . implode(', ', $definitions) . ')';
    }

    /**
     * @param Table $table A table.
     *
     * @throws InvalidArgumentException When an index name would be longer than an identifier may be.
     *
     * @return list<string> A `CREATE INDEX` for each of its indexes, in order.
     */
    #[Override]
    public function createIndexes(Table $table): array
    {
        return (new IndexDdl())->indexes($table->name, $table->constraints);
    }

    /**
     * @param TableGuard $tableGuard A guard on a table (#310).
     *
     * @throws InvalidArgumentException When a function or trigger name would be longer than an identifier may be.
     *
     * @return list<string> Its function and triggers.
     */
    #[Override]
    public function createGuard(TableGuard $tableGuard): array
    {
        return (new Guards())->statements(new PostgresGuardDdl(), $tableGuard);
    }

    /**
     * @return string `SELECT coalesce(to_regclass(?)::text, '') AS found`.
     */
    #[Override]
    public function tableQuery(): string
    {
        return "SELECT coalesce(to_regclass(?)::text, '') AS found";
    }

    /**
     * @param Alteration $alteration Changes to an existing table.
     *
     * @throws InvalidArgumentException When an index name would be longer than an identifier may be.
     *
     * @return list<string> An `ALTER TABLE` for each column added, then for each type change, then for each
     *                      constraint, then a `CREATE INDEX` for each index (#86).
     */
    #[Override]
    public function alterTable(Alteration $alteration): array
    {
        $table = 'ALTER TABLE ' . $alteration->table->value;
        $statements = [];

        foreach ($alteration->added as $column) {
            if (!($column instanceof Column)) {
                continue;
            }

            $statements[] = $table . ' ADD COLUMN ' . (new ColumnDdl(new PostgresTypeNames()))->definition($column);
        }

        $statements = array_merge($statements, $this->retypes($table, $alteration->retyped));

        foreach ((new ClauseDdl())->clauses($alteration->table, $alteration->constraints) as $clause) {
            $statements[] = $table . ' ADD ' . $clause;
        }

        return array_merge($statements, (new IndexDdl())->indexes($alteration->table, $alteration->constraints));
    }

    /**
     * @param string       $table   The `ALTER TABLE` the statements start with.
     * @param list<object> $retyped Retypes, in order.
     *
     * @return list<string> An `ALTER COLUMN ... TYPE` for each, with its `USING` when it has one.
     */
    private function retypes(string $table, array $retyped): array
    {
        $statements = [];

        foreach ($retyped as $retype) {
            if (!($retype instanceof Retype)) {
                continue;
            }

            $using = $retype->using === ''
                ? ''
                : ' USING ' . $retype->using;
            $type = (new PostgresTypeNames())->name($retype->type);
            $statements[] = $table . ' ALTER COLUMN ' . $retype->column->value . ' TYPE ' . $type . $using;
        }

        return $statements;
    }
}
