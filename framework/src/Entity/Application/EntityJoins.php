<?php

declare(strict_types=1);

namespace AIC\Entity\Application;

use AIC\Database\Contracts\SqlDialect;
use AIC\Entity\Domain\EntityJoin;
use AIC\Entity\Domain\EntityType;
use AIC\Entity\Domain\FieldType;
use InvalidArgumentException;

use function array_any;
use function explode;
use function implode;
use function in_array;
use function preg_match;
use function str_contains;

/**
 * A query's joins (#190): each through one of the entity type's reference
 * fields, under a prefix. It writes the query's FROM, every column a row
 * returns (the entity type's, then each joined type's as `prefix_column`),
 * and qualifies a joined field named `prefix.field`.
 */
final class EntityJoins
{
    /**
     * The joins, in the order they were added.
     *
     * @var list<EntityJoin>
     */
    private array $joins = [];

    /** The columns it computes past its fields (#306, #311). */
    private readonly ComputedColumns $computedColumns;

    /**
     * @param EntityType $entityType The entity type queried.
     * @param SqlDialect $sqlDialect The database's dialect, which the query's conditions and columns write in (#368).
     */
    public function __construct(
        private readonly EntityType $entityType,
        private readonly SqlDialect $sqlDialect,
    ) {
        $this->computedColumns = new ComputedColumns($entityType, $sqlDialect);
    }

    /**
     * @return SqlDialect The database's dialect.
     */
    public function dialect(): SqlDialect
    {
        return $this->sqlDialect;
    }

    /**
     * @param string $field    A Reference field of the entity type.
     * @param string $prefix   The joined table's name in the query, an identifier other than the table's.
     * @param bool   $optional Whether a row without a match stays (a left join).
     *
     * @throws InvalidArgumentException When the field is not a reference, or the prefix is malformed or taken.
     */
    public function add(string $field, string $prefix, bool $optional): void
    {
        $reference = $this->entityType->field($field);
        $references = $reference->references;

        if ($reference->type !== FieldType::Reference || !$references instanceof EntityType) {
            throw new InvalidArgumentException('The ' . $this->entityType->table . ' entity\'s field "' . $field . '" is no reference.');
        }

        if (preg_match('/^[a-z_][a-z0-9_]{0,62}$/', $prefix) !== 1 || $this->taken($prefix)) {
            throw new InvalidArgumentException(
                'A join prefix is an identifier that no other table of the query uses; got "' . $prefix . '".',
            );
        }

        $entityJoin = new EntityJoin($reference, $references, $prefix, $optional);
        $this->joins[] = $entityJoin;
    }

    /**
     * @param string $field A joined field, `prefix.field`.
     *
     * @throws InvalidArgumentException When no join has the prefix, or its entity type has no such column.
     *
     * @return string The column, safe to write into SQL.
     */
    public function column(string $field): string
    {
        if (!$this->joinOf($field) instanceof EntityJoin) {
            throw new InvalidArgumentException('The query has no joined field "' . $field . '".');
        }

        return $field;
    }

    /**
     * @param string $field A field of the queried type, or a joined `prefix.field`.
     *
     * @throws InvalidArgumentException When the queried type has no such field.
     *
     * @return bool Whether it is a Numeric field (#374); a joined field the query lacks is not.
     */
    public function numeric(string $field): bool
    {
        $join = $this->joinOf($field);
        [$entityType, $name] = $join instanceof EntityJoin
            ? [$join->entityType, explode('.', $field, 2)[1] ?? '']
            : [$this->entityType, $field];

        if (str_contains($name, '.') || $name === $entityType->key || !in_array($name, $entityType->columns(), true)) {
            return false;
        }

        return $entityType->field($name)->type === FieldType::Numeric;
    }

    /**
     * @return string The table and each join, for a FROM.
     */
    public function from(): string
    {
        $from = $this->entityType->table;

        foreach ($this->joins as $join) {
            $from .= ($join->optional ? ' LEFT JOIN ' : ' INNER JOIN ') . $join->entityType->table . ' AS '
                . $join->prefix . ' ON ' . $join->prefix . '.' . $join->entityType->key . ' = '
                . $this->entityType->table . '.' . $join->field->name;
        }

        return $from;
    }

    /**
     * @return ComputedColumns The columns it computes past its fields.
     */
    public function computed(): ComputedColumns
    {
        return $this->computedColumns;
    }

    /**
     * @throws InvalidArgumentException When two columns have one name.
     *
     * @return DerivedColumns Every column `selected()` returns, by name, with its type (#329).
     */
    public function outputs(): DerivedColumns
    {
        $derivedColumns = new DerivedColumns();
        $derivedColumns->addType($this->entityType, '');

        foreach ($this->joins as $join) {
            $derivedColumns->addType($join->entityType, $join->prefix . '_');
        }

        $types = $this->computedColumns->types();

        foreach ($this->computedColumns->names() as $index => $name) {
            $derivedColumns->add($name, $types[$index] ?? FieldType::Text);
        }

        return $derivedColumns;
    }

    /**
     * @return string The columns a row returns: the entity type's, then each joined type's as `prefix_column`; then
     *                each count or sum over a relation (#306) and each computed column (#311).
     */
    public function selected(): string
    {
        $columns = [];

        foreach ($this->entityType->columns() as $column) {
            $columns[] = $this->entityType->table . '.' . $column;
        }

        foreach ($this->joins as $join) {
            $columns = [...$columns, ...self::joined($join)];
        }

        return implode(', ', $columns) . $this->computedColumns->sql();
    }

    /**
     * @return bool Whether the query joins any table.
     */
    public function hasAny(): bool
    {
        return $this->joins !== [];
    }

    /**
     * @param string $prefix A prefix asked for.
     *
     * @return bool Whether the table or a join already uses it.
     */
    private function taken(string $prefix): bool
    {
        if ($prefix === $this->entityType->table) {
            return true;
        }

        return array_any($this->joins, static fn (EntityJoin $entityJoin): bool => $entityJoin->prefix === $prefix);
    }

    /**
     * @param string $field A joined field, `prefix.field`.
     *
     * @return EntityJoin|null The join whose type has it; null for a field of no join.
     */
    private function joinOf(string $field): ?EntityJoin
    {
        [$prefix, $name] = explode('.', $field, 2) + ['', ''];

        foreach ($this->joins as $join) {
            if ($join->prefix === $prefix && in_array($name, $join->entityType->columns(), true)) {
                return $join;
            }
        }

        return null;
    }

    /**
     * @param EntityJoin $entityJoin A join.
     *
     * @return list<string> Its type's columns, each as `prefix_column`.
     */
    private static function joined(EntityJoin $entityJoin): array
    {
        $columns = [];

        foreach ($entityJoin->entityType->columns() as $column) {
            $columns[] = $entityJoin->prefix . '.' . $column . ' AS ' . $entityJoin->prefix . '_' . $column;
        }

        return $columns;
    }
}
