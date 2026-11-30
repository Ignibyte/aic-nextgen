<?php

declare(strict_types=1);

namespace AIC\Schema\Application;

use AIC\Schema\Contracts\ColumnTypes;
use AIC\Schema\Contracts\Defaults;
use AIC\Schema\Contracts\Expressions;
use AIC\Schema\Contracts\Schema;
use AIC\Schema\Contracts\TableAlteration;
use AIC\Schema\Contracts\TableBuilder;
use AIC\Schema\Domain\Ddl;
use AIC\Schema\Domain\GuardKind;
use AIC\Schema\Domain\Identifier;
use AIC\Schema\Domain\TableGuard;
use AIC\Schema\Domain\View;
use InvalidArgumentException;
use Override;

use function array_map;
use function array_merge;
use function in_array;

/**
 * The Schema one migration describes its tables on: it keeps each table's
 * draft, in order, and compiles them to statements.
 */
final class SchemaPlan implements Schema
{
    /**
     * The TableParts, AlterationDrafts, Views (created or dropped) and TableGuards, in order.
     *
     * @var list<object>
     */
    private array $drafts = [];

    /**
     * The extensions needed, in order: Identifiers, kept as objects so each is narrowed where it is read, the form
     * elephc keeps an element's class in.
     *
     * @var list<object>
     */
    private array $extensions = [];

    /**
     * A plan with nothing described yet.
     *
     * @param SchemaVocabulary $schemaVocabulary What its migrations declare with: the database's (#370).
     */
    public function __construct(private readonly SchemaVocabulary $schemaVocabulary = new SchemaVocabulary())
    {
    }

    /**
     * @return Expressions The typed terms and predicates checks, partial indexes and generated columns take (#310).
     */
    #[Override]
    public function expressions(): Expressions
    {
        return $this->schemaVocabulary->expressions;
    }

    /**
     * @return Defaults The common defaults, `now()` and a jsonb literal (#339).
     */
    #[Override]
    public function defaults(): Defaults
    {
        return $this->schemaVocabulary->defaults;
    }

    /**
     * @param string $table A table this migration or an earlier one created.
     *
     * @throws InvalidArgumentException When the name is not an identifier.
     */
    #[Override]
    public function appendOnly(string $table): void
    {
        $this->drafts[] = new TableGuard(GuardKind::AppendOnly, new Identifier($table), []);
    }

    /**
     * @param string       $table   A table this migration or an earlier one created.
     * @param list<string> $columns Its nullable columns that, once set, stay as they are.
     *
     * @throws InvalidArgumentException When a name is not an identifier or there are no columns.
     */
    #[Override]
    public function finalOnce(string $table, array $columns): void
    {
        $identifiers = array_map(static fn (string $column): Identifier => new Identifier($column), $columns);
        $this->drafts[] = new TableGuard(GuardKind::FinalOnce, new Identifier($table), $identifiers);
    }

    /**
     * @return ColumnTypes Every column type a migration can name (#86).
     */
    #[Override]
    public function types(): ColumnTypes
    {
        return $this->schemaVocabulary->columnTypes;
    }

    /**
     * @param string $table The new table's name.
     *
     * @throws InvalidArgumentException When a constructed value or argument is invalid.
     *
     * @return TableBuilder Its columns, added in order.
     */
    #[Override]
    public function create(string $table): TableBuilder
    {
        $tableParts = new TableParts(new Identifier($table));
        $this->drafts[] = $tableParts;

        return $tableParts->builder($this->schemaVocabulary->columnTypes);
    }

    /**
     * @param string $table A table an earlier migration created.
     *
     * @throws InvalidArgumentException When the name is not an identifier.
     *
     * @return TableAlteration Its columns to add or change, and its constraints and indexes to add.
     */
    #[Override]
    public function alter(string $table): TableAlteration
    {
        $alterationDraft = new AlterationDraft(new Identifier($table));
        $this->drafts[] = $alterationDraft;

        return $alterationDraft;
    }

    /**
     * @param string $name A Postgres extension the migration needs.
     *
     * @throws InvalidArgumentException When the name is not an identifier.
     */
    #[Override]
    public function extension(string $name): void
    {
        $this->extensions[] = new Identifier($name);
    }

    /**
     * @param string $name   The view's name, an identifier.
     * @param string $select The SELECT it shows.
     *
     * @throws InvalidArgumentException When the name is not an identifier, or the SELECT is empty.
     */
    #[Override]
    public function view(string $name, string $select): void
    {
        $this->drafts[] = new View(new Identifier($name), $select);
    }

    /**
     * @param string $name The view's name, an identifier.
     *
     * @throws InvalidArgumentException When the name is not an identifier.
     */
    #[Override]
    public function dropView(string $name): void
    {
        $this->drafts[] = new View(new Identifier($name), null);
    }

    /**
     * @param Ddl          $ddl          The database's DDL (#370).
     * @param list<string> $droppedViews Views a later migration drops: their creation is skipped, since a database
     *                                   replaying both never needs them; empty to plan every one (a checksum's plan).
     *
     * @throws InvalidArgumentException When a table names a column it lacks, an alteration adds nothing, an index name
     *                                  is too long, or the database cannot write a declaration.
     *
     * @return list<string> The statements, in order: the extensions first, then each table with its indexes, each
     *                      alteration, each view and each guard.
     */
    public function statements(Ddl $ddl, array $droppedViews = []): array
    {
        $statements = $this->extensionStatements($ddl);

        foreach ($this->drafts as $draft) {
            $skipped = $draft instanceof View && $draft->select !== null && in_array($draft->identifier->value, $droppedViews, true);

            if ($skipped) {
                continue;
            }

            $statements = [...$statements, ...self::drafted($draft, $ddl)];
        }

        return $statements;
    }

    /**
     * @return list<string> The views this plan drops (#358).
     */
    public function droppedViews(): array
    {
        $dropped = [];

        foreach ($this->drafts as $draft) {
            if (!$draft instanceof View || $draft->select !== null) {
                continue;
            }

            $dropped[] = $draft->identifier->value;
        }

        return $dropped;
    }

    /**
     * @param Ddl $ddl The database's DDL.
     *
     * @throws InvalidArgumentException When the database has no stand-in for an extension.
     *
     * @return list<string> What enables each extension, in order.
     */
    private function extensionStatements(Ddl $ddl): array
    {
        $statements = [];

        foreach ($this->extensions as $extension) {
            if (!$extension instanceof Identifier) {
                continue;
            }

            $statements = [...$statements, ...$ddl->createExtension($extension)];
        }

        return $statements;
    }

    /**
     * @param object $draft A TableParts, an AlterationDraft, a View or a TableGuard.
     * @param Ddl    $ddl   The database's DDL.
     *
     * @throws InvalidArgumentException When a table names a column it lacks, an alteration adds nothing, or an index name is too long.
     *
     * @return list<string> Its statements.
     */
    private static function drafted(object $draft, Ddl $ddl): array
    {
        if ($draft instanceof AlterationDraft) {
            return $ddl->alterTable($draft->alteration());
        }

        if ($draft instanceof View) {
            return $ddl->view($draft);
        }

        if ($draft instanceof TableGuard) {
            return $ddl->createGuard($draft);
        }

        if (!$draft instanceof TableParts) {
            return [];
        }

        $table = $draft->table();

        return array_merge([$ddl->createTable($table)], $ddl->createIndexes($table));
    }
}
