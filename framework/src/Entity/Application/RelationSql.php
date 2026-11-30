<?php

declare(strict_types=1);

namespace AIC\Entity\Application;

use AIC\Database\Contracts\SqlDialect;
use AIC\Entity\Domain\AggregateFunction;
use AIC\Entity\Domain\Comparison;
use AIC\Entity\Domain\Condition;
use AIC\Entity\Domain\EntityType;
use AIC\Entity\Domain\FieldType;
use AIC\Entity\Domain\OwnerCondition;
use AIC\Entity\Domain\RelatedValue;
use AIC\Entity\Domain\Relation;
use InvalidArgumentException;

use function in_array;

/**
 * A relation's correlated subqueries for an owner's query (#306): a count, a
 * sum, and an EXISTS with conditions on the target's fields, each bound like
 * the query's own. The target (and a ManyToMany's pivot) is named by its table,
 * so a relation to the owner's own table is refused, as is a Polymorphic one,
 * which loads but does not filter or count.
 */
final readonly class RelationSql
{
    /**
     * @param SqlDialect $sqlDialect The database's dialect, which the target's conditions write in (#368).
     */
    public function __construct(
        private SqlDialect $sqlDialect,
    ) {
    }

    /**
     * @param EntityType $entityType The query's entity type.
     * @param string     $name       One of its relations.
     *
     * @throws InvalidArgumentException When it has no such relation, or the relation cannot be counted.
     *
     * @return string `(SELECT count(*) ...)`, an integer per owner row.
     */
    public function count(EntityType $entityType, string $name): string
    {
        [$scope] = $this->scope($entityType, $entityType->relation($name), []);

        return '(SELECT CAST(count(*) AS integer)' . $scope . ')';
    }

    /**
     * @param EntityType $entityType The query's entity type.
     * @param string     $name       One of its relations.
     * @param string     $field      A field of the relation's target.
     *
     * @throws InvalidArgumentException When it has no such relation or field, or the relation cannot be summed.
     *
     * @return string `(SELECT CAST(coalesce(sum(...), 0) AS text) ...)`, the sum as text, 0 for none.
     */
    public function sum(EntityType $entityType, string $name, string $field): string
    {
        $relation = $entityType->relation($name);
        $target = $this->target($entityType, $relation);

        if (!in_array($field, $target->columns(), true)) {
            throw new InvalidArgumentException('The ' . $target->table . ' entity has no field "' . $field . '" to sum.');
        }

        [$scope] = $this->scope($entityType, $relation, []);

        return '(SELECT CAST(coalesce(' . $this->total($target, $field, 'sum') . ', 0) AS text)' . $scope . ')';
    }

    /**
     * @param EntityType                     $entityType The query's entity type.
     * @param string                         $name       One of its relations.
     * @param list<Condition|OwnerCondition> $conditions Conditions on the target's fields, all of which a related row
     *                                                   meets; an OwnerCondition against the owner's column (#362).
     *
     * @throws InvalidArgumentException When it has no such relation, the relation cannot be filtered by, or a condition
     *                                  names no target or owner field.
     *
     * @return array{string, list<string|int>} `EXISTS (SELECT 1 ...)` and its values.
     */
    public function exists(EntityType $entityType, string $name, array $conditions): array
    {
        [$scope, $params] = $this->scope($entityType, $entityType->relation($name), $conditions);

        return ['EXISTS (SELECT 1' . $scope . ')', $params];
    }

    /**
     * @param EntityType   $entityType   The query's entity type.
     * @param RelatedValue $relatedValue An aggregate over one of its relations (#362).
     *
     * @throws InvalidArgumentException When it has no such relation or field, the relation cannot be a subquery, or a
     *                                  condition names no target or owner field.
     *
     * @return array{string, list<string|int>} `(SELECT <aggregate> ...)` and its values: a count as an integer, the
     *                                         rest as text.
     */
    public function aggregate(EntityType $entityType, RelatedValue $relatedValue): array
    {
        $relation = $entityType->relation($relatedValue->relation);
        $target = $this->target($entityType, $relation);
        $field = $relatedValue->field;

        if ($field !== '' && !in_array($field, $target->columns(), true)) {
            throw new InvalidArgumentException('The ' . $target->table . ' entity has no field "' . $field . '".');
        }

        $column = $field === ''
            ? '*'
            : $target->table . '.' . $field;
        [$scope, $params] = $this->scope($entityType, $relation, $relatedValue->conditions);
        $aggregate = match ($relatedValue->aggregateFunction) {
            AggregateFunction::Count => 'CAST(count(' . $column . ') AS integer)',
            AggregateFunction::Sum => 'CAST(' . $this->total($target, $field, 'sum') . ' AS text)',
            AggregateFunction::Minimum => 'CAST(' . $this->total($target, $field, 'min') . ' AS text)',
            AggregateFunction::Maximum => 'CAST(' . $this->total($target, $field, 'max') . ' AS text)',
            AggregateFunction::Average => throw new InvalidArgumentException('A related value is no Average.'),
        };

        return ['(SELECT ' . $aggregate . $scope . ')', $params];
    }

    /**
     * @param EntityType                     $entityType The owner.
     * @param Relation                       $relation   One of its relations.
     * @param list<Condition|OwnerCondition> $conditions Conditions on the target's fields; an OwnerCondition compares
     *                                                   one with the owner's column.
     *
     * @throws InvalidArgumentException When the relation cannot be a subquery, or a condition names no target or owner
     *                                  field.
     *
     * @return array{string, list<string|int>} ` FROM ... WHERE <link> AND <conditions>` and its values.
     */
    private function scope(EntityType $entityType, Relation $relation, array $conditions): array
    {
        $target = $this->target($entityType, $relation);
        $entityConditions = new EntityConditions($target, new EntityJoins($target, $this->sqlDialect));
        $through = $relation->pivot instanceof EntityType
            ? $relation->pivot->table
            : $target->table;
        $entityConditions->subquery($through . '.' . $relation->key . ' = ' . $entityType->table . '.' . $entityType->key, []);

        foreach ($conditions as $condition) {
            if ($condition instanceof OwnerCondition) {
                $entityConditions->subquery($this->owned($entityType, $entityConditions, $condition), []);

                continue;
            }

            $entityConditions->add($condition);
        }

        return [' FROM ' . $this->from($relation, $target) . $entityConditions->sql(), $entityConditions->params()];
    }

    /**
     * @param EntityType       $entityType       The owner.
     * @param EntityConditions $entityConditions The target's conditions, which resolve its field.
     * @param OwnerCondition   $ownerCondition   A related field against the owner's column.
     *
     * @throws InvalidArgumentException When either field is missing.
     *
     * @return string `<target column> <op> <owner column>`, both qualified; lower() on both for EqualsIgnoringCase.
     */
    private function owned(
        EntityType $entityType,
        EntityConditions $entityConditions,
        OwnerCondition $ownerCondition,
    ): string {
        $ownerField = $ownerCondition->ownerField;

        if ($ownerField !== $entityType->key && !in_array($ownerField, $entityType->columns(), true)) {
            throw new InvalidArgumentException('The ' . $entityType->table . ' entity has no field "' . $ownerField . '".');
        }

        $related = $entityConditions->column($ownerCondition->field);
        $owner = $entityType->table . '.' . $ownerField;

        return $ownerCondition->comparison === Comparison::EqualsIgnoringCase
            ? 'lower(' . $related . ') = lower(' . $owner . ')'
            : $related . ' ' . $ownerCondition->comparison->value . ' ' . $owner;
    }

    /**
     * @param Relation   $relation   A relation that is not Polymorphic.
     * @param EntityType $entityType Its target.
     *
     * @return string Its tables: the target's, or the pivot's joined to the target's.
     */
    private function from(Relation $relation, EntityType $entityType): string
    {
        $pivot = $relation->pivot;

        return $pivot instanceof EntityType
            ? $pivot->table . ' INNER JOIN ' . $entityType->table . ' ON ' . $entityType->table . '.' . $entityType->key . ' = '
                . $pivot->table . '.' . $relation->otherKey
            : $entityType->table;
    }

    /**
     * @param EntityType $entityType The owner.
     * @param Relation   $relation   One of its relations.
     *
     * @throws InvalidArgumentException When it is Polymorphic, or its target or pivot is the owner's own table.
     *
     * @return EntityType Its target.
     */
    private function target(EntityType $entityType, Relation $relation): EntityType
    {
        $target = $relation->target;
        $pivot = $relation->pivot;
        $tables = [
            $target instanceof EntityType ? $target->table : '',
            $pivot instanceof EntityType ? $pivot->table : '',
        ];

        if (!$target instanceof EntityType || in_array($entityType->table, $tables, true)) {
            throw new InvalidArgumentException('Relation "' . $relation->name . '" cannot be a subquery: it is polymorphic,'
                . ' or relates the ' . $entityType->table . ' table to itself.');
        }

        return $target;
    }

    /**
     * @param EntityType $entityType The relation's target.
     * @param string     $field      One of its fields.
     * @param string     $function   `sum`, `min` or `max`.
     *
     * @throws InvalidArgumentException When it has no such field.
     *
     * @return string The aggregate over the field: a Numeric one's through the dialect's decimals (#371).
     */
    private function total(EntityType $entityType, string $field, string $function): string
    {
        $column = $entityType->table . '.' . $field;

        return $field !== $entityType->key && $entityType->field($field)->type === FieldType::Numeric
            ? $this->sqlDialect->decimals()->total($function, $column, '')
            : $function . '(' . $column . ')';
    }
}
