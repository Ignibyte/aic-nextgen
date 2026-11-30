<?php

declare(strict_types=1);

namespace AIC\Entity\Application;

use AIC\Database\Contracts\Database;
use AIC\Database\Contracts\QueryException;
use AIC\Database\Contracts\Rows;
use AIC\Entity\Domain\Aggregate;
use AIC\Entity\Domain\Direction;
use AIC\Entity\Domain\EntityType;
use AIC\Entity\Domain\Grouping;
use InvalidArgumentException;

use function count;
use function implode;
use function range;

/**
 * What a query's matching rows add up to (#184): their count, a field's sum
 * and largest value, and a field's distinct values; by group, counts, sums
 * and rounded averages (#209); a report of several named aggregates per group
 * (#356). Sums, averages and maxima come back as text, so a Numeric field's
 * money never passes through a float.
 */
final readonly class EntityTotals
{
    /**
     * @param Database         $database         The database.
     * @param EntityType       $entityType       The queried type, for a report's field types.
     * @param EntityJoins      $entityJoins      The query's table and joins.
     * @param EntityConditions $entityConditions The query's conditions.
     */
    public function __construct(
        private Database $database,
        private EntityType $entityType,
        private EntityJoins $entityJoins,
        private EntityConditions $entityConditions,
    ) {
    }

    /**
     * @throws QueryException When the query fails.
     *
     * @return int How many rows match.
     */
    public function count(): int
    {
        return $this->database->fetchOne($this->select('CAST(count(*) AS integer)'), $this->entityConditions->params())->int('total');
    }

    /**
     * @param string $field An Integer or Numeric field.
     *
     * @throws QueryException           When the query fails.
     * @throws InvalidArgumentException When the entity type has no such field.
     *
     * @return string The matching rows' sum, as text; `0` when none match.
     */
    public function sum(string $field): string
    {
        $sql = $this->select('CAST(coalesce(' . $this->entityConditions->total($field, 'sum') . ', 0) AS text)');

        return $this->database->fetchOne($sql, $this->entityConditions->params())->string('total');
    }

    /**
     * @param string $field A field.
     *
     * @throws QueryException           When the query fails.
     * @throws InvalidArgumentException When the entity type has no such field.
     *
     * @return string|null The matching rows' largest value, as text; null when none match.
     */
    public function max(string $field): ?string
    {
        $sql = $this->select('CAST(' . $this->entityConditions->total($field, 'max') . ' AS text)');

        return $this->database->fetchOne($sql, $this->entityConditions->params())->stringOrNull('total');
    }

    /**
     * @param string $field A field.
     *
     * @throws QueryException           When the query fails.
     * @throws InvalidArgumentException When the entity type has no such field.
     *
     * @return list<string> The field's distinct values among the matching rows, as text, in the field's order; null
     *                      values left out.
     */
    public function values(string $field): array
    {
        $column = $this->entityConditions->column($field);
        $sql = 'SELECT DISTINCT ' . $column . ', ' . $this->entityJoins->text($field, $column) . ' AS value FROM '
            . $this->entityJoins->from()
            . $this->nonNull($column) . ' ORDER BY ' . $column;
        $values = [];

        foreach ($this->database->fetchAll($sql, $this->entityConditions->params()) as $row) {
            $values[] = $row->string('value');
        }

        return $values;
    }

    /**
     * @param string $field A field to group the matching rows by.
     *
     * @throws QueryException           When the query fails.
     * @throws InvalidArgumentException When the query has no such field.
     *
     * @return array<string, int> How many rows each value of the field has, as text, largest first; null left out.
     */
    public function countBy(string $field): array
    {
        $counts = [];

        foreach ($this->grouped('CAST(count(*) AS integer)', $field) as $row) {
            $counts[$row->string('value')] = (int) $row->string('total');
        }

        return $counts;
    }

    /**
     * @param string $field An Integer or Numeric field to add up.
     * @param string $group A field to group the matching rows by.
     *
     * @throws QueryException           When the query fails.
     * @throws InvalidArgumentException When the query has no such field.
     *
     * @return array<string, string> Each group's sum, as text, by the group's value as text, largest first; null
     *                               groups left out.
     */
    public function sumBy(string $field, string $group): array
    {
        $sums = [];
        $sum = 'coalesce(' . $this->entityConditions->total($field, 'sum') . ', 0)';

        foreach ($this->grouped($sum, $group) as $row) {
            $sums[$row->string('value')] = $row->string('total');
        }

        return $sums;
    }

    /**
     * @param string $field An Integer or Numeric field to average.
     * @param string $group A field to group the matching rows by.
     * @param int    $scale How many decimal places to round each average to, from 0.
     *
     * @throws QueryException           When the query fails.
     * @throws InvalidArgumentException When the query has no such field, or the scale is below 0.
     *
     * @return array<string, string> Each group's average, rounded, as text, by the group's value as text, largest
     *                               first; null groups left out.
     */
    public function averageBy(string $field, string $group, int $scale = 0): array
    {
        if ($scale < 0) {
            throw new InvalidArgumentException("An average's scale is 0 or more, not " . $scale . '.');
        }

        $averages = [];
        $average = 'round(avg(' . $this->entityConditions->column($field) . '), ' . $scale . ')';

        foreach ($this->grouped($average, $group) as $row) {
            $averages[$row->string('value')] = $row->string('total');
        }

        return $averages;
    }

    /**
     * @param list<Grouping>  $groupings  What the matching rows are grouped by; none for one row over them all.
     * @param list<Aggregate> $aggregates What each group computes, one at least.
     * @param int             $limit      How many groups to read, the first by the groupings' order; 0 for all (#358).
     *
     * @throws QueryException           When the query fails.
     * @throws InvalidArgumentException When there is no aggregate, an alias repeats, a field is missing or of the
     *                                  wrong type, or the limit is below 0.
     *
     * @return Rows One row per group, ordered by the groupings, each in its direction, each grouping and aggregate
     *              under its alias: a count as an integer, everything else as text; a group whose key is null is kept.
     */
    public function report(array $groupings, array $aggregates, int $limit = 0): Rows
    {
        if ($limit < 0) {
            throw new InvalidArgumentException('A report reads 0 groups (all of them) or more, not ' . $limit . '.');
        }

        $aggregateSql = new AggregateSql($this->entityType, $this->entityConditions, $this->entityJoins);
        $sql = 'SELECT ' . $aggregateSql->columns($groupings, $aggregates) . ' FROM ' . $this->entityJoins->from()
            . $this->entityConditions->sql() . self::groupedAndOrdered($groupings) . ($limit > 0 ? ' LIMIT ' . $limit : '');

        return $this->database->fetchAll($sql, [...$aggregateSql->params($groupings, $aggregates), ...$this->entityConditions->params()]);
    }

    /**
     * @param string $aggregate An aggregate over the matching rows.
     * @param string $group     The field to group them by.
     *
     * @throws QueryException           When the query fails.
     * @throws InvalidArgumentException When the query has no such field.
     *
     * @return Rows One row per group: its value as `value`, the aggregate as text in `total` (an integer
     *              sum is a bigint, which PDO hands back as an int, #211), largest first by the aggregate.
     */
    private function grouped(string $aggregate, string $group): Rows
    {
        $column = $this->entityConditions->column($group);
        $sql = 'SELECT ' . $this->entityJoins->text($group, $column) . ' AS value, CAST(' . $aggregate . ' AS text) AS total FROM '
            . $this->entityJoins->from()
            . $this->nonNull($column) . ' GROUP BY ' . $column . ' ORDER BY ' . $aggregate . ' DESC, 1';

        return $this->database->fetchAll($sql, $this->entityConditions->params());
    }

    /**
     * @param string $column A qualified column.
     *
     * @return string The query's WHERE with the column's not-null test joined to it, or a WHERE of that test alone
     *                when the conditions wrote none: a soft-deleting type's live scope is a WHERE with no condition
     *                added (#348).
     */
    private function nonNull(string $column): string
    {
        $where = $this->entityConditions->sql();

        return $where . ($where === '' ? ' WHERE ' : ' AND ') . $column . ' IS NOT NULL';
    }

    /**
     * @param string $expression An aggregate over the entity type's columns.
     *
     * @return string The statement that reads it as `total` over the matching rows.
     */
    private function select(string $expression): string
    {
        return 'SELECT ' . $expression . ' AS total FROM ' . $this->entityJoins->from() . $this->entityConditions->sql();
    }

    /**
     * @param list<Grouping> $groupings A report's groupings.
     *
     * @return string Its `GROUP BY` and `ORDER BY` by position, each grouping in its direction; empty for none.
     */
    private static function groupedAndOrdered(array $groupings): string
    {
        if ($groupings === []) {
            return '';
        }

        $orders = [];

        foreach ($groupings as $position => $grouping) {
            $orders[] = ($position + 1) . ($grouping->direction === Direction::Descending ? ' DESC' : '');
        }

        return ' GROUP BY ' . implode(', ', range(1, count($groupings))) . ' ORDER BY ' . implode(', ', $orders);
    }
}
