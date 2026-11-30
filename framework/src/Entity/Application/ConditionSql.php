<?php

declare(strict_types=1);

namespace AIC\Entity\Application;

use AIC\Database\Contracts\Capability;
use AIC\Database\Contracts\SqlDialect;
use AIC\Entity\Domain\Comparison;
use InvalidArgumentException;

use function is_bool;

/**
 * How EntityConditions writes one condition (#184, #311): the comparison's
 * SQL, a value as bound, and a test against null, in the database's dialect
 * (#368).
 */
final readonly class ConditionSql
{
    /**
     * @param SqlDialect $sqlDialect How the database writes containment, likeness and bools (#368).
     */
    public function __construct(
        private SqlDialect $sqlDialect,
    ) {
    }

    /**
     * @param string     $column     The column, safe to write into SQL.
     * @param Comparison $comparison How it is compared.
     * @param string     $mark       Its value's mark: `?`, or a decimal's number (#374).
     *
     * @throws InvalidArgumentException When it is Contains or Similar and the database lacks the capability.
     *
     * @return string The condition, with one `?` for its value: the operator, the dialect's containment or likeness
     *                (#311, #368), or a lower case.
     */
    public function compared(string $column, Comparison $comparison, string $mark = '?'): string
    {
        return match ($comparison) {
            Comparison::Contains => $this->capable(Capability::JsonContainment, 'Contains', $this->sqlDialect->jsonContains($column)),
            Comparison::Similar => $this->capable(Capability::Similarity, 'Similar', $this->sqlDialect->similarTo($column)),
            Comparison::EqualsIgnoringCase => 'lower(' . $column . ') = lower(?)',
            Comparison::Equals, Comparison::NotEquals, Comparison::LessOrEqual, Comparison::GreaterOrEqual,
            Comparison::LessThan, Comparison::GreaterThan => $column . ' ' . $comparison->value . ' ' . $mark,
        };
    }

    /**
     * @param string|int|bool $value A condition's value.
     *
     * @return string|int It as bound: a bool as the dialect binds it.
     */
    public function bound(string|int|bool $value): string|int
    {
        if (!is_bool($value)) {
            return $value;
        }

        return $this->sqlDialect->boolean($value);
    }

    /**
     * @param Comparison $comparison How a field is compared with null.
     *
     * @throws InvalidArgumentException When it is an ordering comparison.
     *
     * @return string ` IS NULL` or ` IS NOT NULL`.
     */
    public function nullTest(Comparison $comparison): string
    {
        if ($comparison === Comparison::Equals) {
            return ' IS NULL';
        }

        if ($comparison === Comparison::NotEquals) {
            return ' IS NOT NULL';
        }

        throw new InvalidArgumentException('Only Equals and NotEquals compare a field with null.');
    }

    /**
     * @param Capability $capability The form's capability.
     * @param string     $name       The comparison, for the message.
     * @param string     $sql        The dialect's condition.
     *
     * @throws InvalidArgumentException When the database lacks the capability.
     *
     * @return string The condition.
     */
    private function capable(Capability $capability, string $name, string $sql): string
    {
        if (!$this->sqlDialect->supports($capability)) {
            throw new InvalidArgumentException('This database lacks ' . $capability->name . ', so ' . $name . ' cannot be used.');
        }

        return $sql;
    }
}
