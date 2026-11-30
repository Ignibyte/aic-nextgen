<?php

declare(strict_types=1);

namespace AIC\Entity\Application;

use AIC\Database\Contracts\DateText;
use AIC\Entity\Domain\Aggregate;
use AIC\Entity\Domain\AggregateFunction;
use AIC\Entity\Domain\Condition;
use AIC\Entity\Domain\DateBucket;
use AIC\Entity\Domain\DaysBetween;
use AIC\Entity\Domain\EntityType;
use AIC\Entity\Domain\FieldType;
use AIC\Entity\Domain\Grouping;
use InvalidArgumentException;

use function array_map;
use function implode;
use function in_array;
use function is_string;
use function str_contains;

/**
 * A report's SELECT list (#356): each grouping as text, each aggregate under
 * its alias with its own `FILTER (WHERE …)`, every field resolved and checked
 * against the queried type before any SQL is written. A filter's values are
 * bound, in the order its marks appear.
 */
final readonly class AggregateSql
{
    /**
     * @param EntityType       $entityType       The queried type, for its fields' types.
     * @param EntityConditions $entityConditions The query's conditions, which resolve a field to its column.
     * @param EntityJoins      $entityJoins      The query's joins, with the database's dialect for days, buckets,
     *                                           filters and a bool's text (#368, #371).
     */
    public function __construct(
        private EntityType $entityType,
        private EntityConditions $entityConditions,
        private EntityJoins $entityJoins,
    ) {
    }

    /**
     * @param list<Grouping>  $groupings  What the rows are grouped by.
     * @param list<Aggregate> $aggregates What each group computes; one at least.
     *
     * @throws InvalidArgumentException When there is no aggregate, an alias repeats, or a field is missing or of the
     *                                  wrong type.
     *
     * @return string The columns, groupings first.
     */
    public function columns(array $groupings, array $aggregates): string
    {
        $this->checkAliases($groupings, $aggregates);

        $columns = array_map(fn (Grouping $grouping): string => $this->grouping($grouping) . ' AS ' . $grouping->alias, $groupings);

        foreach ($aggregates as $aggregate) {
            $columns[] = $this->aggregate($aggregate) . ' AS ' . $aggregate->alias;
        }

        return implode(', ', $columns);
    }

    /**
     * @param list<Grouping>  $groupings  The report's groupings.
     * @param list<Aggregate> $aggregates The report's aggregates.
     *
     * @return list<string|int> The days the groupings count to, then each aggregate's day and its filter's values: the
     *                          order of their marks in the SELECT list (#357).
     */
    public function params(array $groupings, array $aggregates): array
    {
        $conditionSql = new ConditionSql($this->entityJoins->dialect());
        $params = [];

        foreach ($groupings as $grouping) {
            $params = [...$params, ...$this->dayParams($grouping->field)];
        }

        foreach ($aggregates as $aggregate) {
            $params = [...$params, ...$this->dayParams($aggregate->field), ...$this->filterParams($conditionSql, $aggregate->conditions)];
        }

        return $params;
    }

    /**
     * @param string|DaysBetween $field A grouping's or an aggregate's field.
     *
     * @return list<string> The day it counts to, if it counts days.
     */
    private function dayParams(string|DaysBetween $field): array
    {
        return $field instanceof DaysBetween
            ? [$field->calendarDay->day]
            : [];
    }

    /**
     * @param string|DaysBetween $field A field, a joined field, or days from a date field.
     *
     * @throws InvalidArgumentException When the field is missing, or days meet a field that holds no date.
     *
     * @return string Its column, or the days from its date to the bound day as an integer.
     */
    private function expression(string|DaysBetween $field): string
    {
        if (is_string($field)) {
            return $this->entityConditions->column($field);
        }

        $dates = [FieldType::Date, FieldType::Timestamp, FieldType::CreatedAt, FieldType::UpdatedAt];
        $this->requireType($field->field, $dates, 'days');

        return $this->entityJoins->dialect()->daysTo($this->entityConditions->column($field->field));
    }

    /**
     * @param ConditionSql    $conditionSql How a value is bound.
     * @param list<Condition> $conditions   An aggregate's conditions.
     *
     * @return list<string|int> Their values, null tests left out.
     */
    private function filterParams(ConditionSql $conditionSql, array $conditions): array
    {
        $params = [];

        foreach ($conditions as $condition) {
            if ($condition->value === null) {
                continue;
            }

            $params[] = $conditionSql->bound($condition->value);
        }

        return $params;
    }

    /**
     * @param list<Grouping>  $groupings  The groupings.
     * @param list<Aggregate> $aggregates The aggregates.
     *
     * @throws InvalidArgumentException When there is no aggregate or an alias is used twice.
     */
    private function checkAliases(array $groupings, array $aggregates): void
    {
        if ($aggregates === []) {
            throw new InvalidArgumentException('A report computes one aggregate at least.');
        }

        $aliases = [];

        foreach ([...$groupings, ...$aggregates] as $named) {
            if (in_array($named->alias, $aliases, true)) {
                throw new InvalidArgumentException('A report names each column once; "' . $named->alias . '" repeats.');
            }

            $aliases[] = $named->alias;
        }
    }

    /**
     * @param Grouping $grouping A grouping.
     *
     * @throws InvalidArgumentException When its field is missing, or a bucket meets a field that holds no date.
     *
     * @return string Its value as text.
     */
    private function grouping(Grouping $grouping): string
    {
        $column = $this->expression($grouping->field);

        if ($grouping->dateBucket !== DateBucket::None && is_string($grouping->field)) {
            $dates = [FieldType::Date, FieldType::Timestamp, FieldType::CreatedAt, FieldType::UpdatedAt];
            $this->requireType($grouping->field, $dates, 'a date bucket');
        }

        return match ($grouping->dateBucket) {
            DateBucket::None => is_string($grouping->field)
                ? $this->entityJoins->text($grouping->field, $column)
                : 'CAST(' . $column . ' AS text)',
            DateBucket::Day => $this->entityJoins->dialect()->dateText($column, DateText::Day),
            DateBucket::Month => $this->entityJoins->dialect()->dateText($column, DateText::Month),
            DateBucket::Year => $this->entityJoins->dialect()->dateText($column, DateText::Year),
        };
    }

    /**
     * @param Aggregate $aggregate An aggregate.
     *
     * @throws InvalidArgumentException When a field it reads is missing, or a sum or average meets a field that is not
     *                                  a number.
     *
     * @return string Its expression, cast to the type it is read as.
     */
    private function aggregate(Aggregate $aggregate): string
    {
        $filter = $this->filter($aggregate->conditions);
        $column = $aggregate->field === ''
            ? '*'
            : $this->expression($aggregate->field);
        $averaged = in_array($aggregate->aggregateFunction, [AggregateFunction::Sum, AggregateFunction::Average], true);

        if ($averaged && is_string($aggregate->field)) {
            $this->requireType($aggregate->field, [FieldType::Integer, FieldType::Numeric], 'a sum or an average');
        }

        return match ($aggregate->aggregateFunction) {
            AggregateFunction::Count => 'CAST(count(' . $column . ')' . $filter . ' AS integer)',
            AggregateFunction::Sum => 'CAST(coalesce(' . $this->total($aggregate, 'sum', $column, $filter) . ', 0) AS text)',
            AggregateFunction::Average => 'CAST(round(avg(' . $column . ')' . $filter . ', ' . $aggregate->scale . ') AS text)',
            AggregateFunction::Minimum => 'CAST(' . $this->total($aggregate, 'min', $column, $filter) . ' AS text)',
            AggregateFunction::Maximum => 'CAST(' . $this->total($aggregate, 'max', $column, $filter) . ' AS text)',
        };
    }

    /**
     * @param list<Condition> $conditions An aggregate's conditions.
     *
     * @throws InvalidArgumentException When a field is missing, or null meets an ordering comparison.
     *
     * @return string ` FILTER (WHERE …)` with a mark per value, or empty when there is none.
     */
    private function filter(array $conditions): string
    {
        if ($conditions === []) {
            return '';
        }

        $conditionSql = new ConditionSql($this->entityJoins->dialect());
        $clauses = [];

        foreach ($conditions as $condition) {
            $column = $this->entityConditions->column($condition->field);
            $clauses[] = $condition->value === null
                ? $column . $conditionSql->nullTest($condition->comparison)
                : $conditionSql->compared($column, $condition->comparison);
        }

        return ' FILTER (WHERE ' . implode(' AND ', $clauses) . ')';
    }

    /**
     * @param string          $field The field.
     * @param list<FieldType> $types The types it may have.
     * @param string          $use   What needs it, for the message.
     *
     * @throws InvalidArgumentException When it is a joined field, the key, or of another type.
     */
    private function requireType(string $field, array $types, string $use): void
    {
        $type = str_contains($field, '.') || $field === $this->entityType->key
            ? null
            : $this->entityType->field($field)->type;

        if ($type === null || !in_array($type, $types, true)) {
            throw new InvalidArgumentException(
                'The ' . $this->entityType->table . ' field "' . $field . '" cannot take ' . $use . ': it needs a field of the'
                . ' type itself of a matching type.',
            );
        }
    }

    /**
     * @param Aggregate $aggregate An aggregate.
     * @param string    $function  `sum`, `min` or `max`.
     * @param string    $column    Its expression.
     * @param string    $filter    Its ` FILTER (WHERE …)`, or empty.
     *
     * @throws InvalidArgumentException When its field is missing.
     *
     * @return string The aggregate: over a field through the query's totals, so a Numeric one keeps its scale.
     */
    private function total(Aggregate $aggregate, string $function, string $column, string $filter): string
    {
        return is_string($aggregate->field) && $aggregate->field !== ''
            ? $this->entityConditions->total($aggregate->field, $function, $filter)
            : $function . '(' . $column . ')' . $filter;
    }
}
