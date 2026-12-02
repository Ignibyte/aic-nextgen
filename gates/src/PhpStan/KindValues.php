<?php

declare(strict_types=1);

namespace Gates\PhpStan;

use PhpParser\Modifiers;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\If_;

use function array_all;
use function is_string;
use function sprintf;

/**
 * A value's construction (#388), read from its syntax: every property promoted in the constructor and public, and
 * a constructor body of guards only, each an `if` whose body throws. A theme component's constructor (#388) has no
 * body at all.
 */
final readonly class KindValues
{
    /**
     * @param Class_ $class A value class.
     *
     * @return list<string> What its construction breaks, in words.
     */
    public function broken(Class_ $class): array
    {
        $broken = [];

        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $propertyItem) {
                $broken[] = sprintf(
                    '$%s is declared outside the constructor; a value promotes every property',
                    $propertyItem->name->toString(),
                );
            }
        }

        $constructor = $class->getMethod('__construct');

        if ($constructor === null) {
            return $broken;
        }

        return [...$broken, ...$this->promoted($constructor->params), ...self::guards($constructor->stmts ?? [])];
    }

    /**
     * @param array<Param> $params A constructor's parameters.
     *
     * @return list<string> Each promoted parameter that is not public, in words.
     */
    public function promoted(array $params): array
    {
        $broken = [];

        foreach ($params as $param) {
            if ($param->flags === 0 || !(($param->flags & Modifiers::PUBLIC) === 0)) {
                continue;
            }

            $broken[] = sprintf('$%s is not public; a value\'s properties are its public face', self::name($param));
        }

        return $broken;
    }

    /**
     * @param array<Stmt> $stmts A constructor's body.
     *
     * @return list<string> Each statement that is not a guard, in words.
     */
    private static function guards(array $stmts): array
    {
        $broken = [];

        foreach ($stmts as $stmt) {
            if (self::guard($stmt)) {
                continue;
            }

            $broken[] = sprintf(
                'its constructor does more than guard at line %d; a value is built by whoever builds it',
                $stmt->getStartLine(),
            );
        }

        return $broken;
    }

    /**
     * @param Stmt $stmt A constructor statement.
     *
     * @return bool Whether it is an `if` with no `else` whose every statement throws.
     */
    private static function guard(Stmt $stmt): bool
    {
        return $stmt instanceof If_ && $stmt->else === null && $stmt->elseifs === [] && $stmt->stmts !== [] && self::throws($stmt->stmts);
    }

    /**
     * @param array<Stmt> $stmts A guard's body.
     *
     * @return bool Whether every statement throws.
     */
    private static function throws(array $stmts): bool
    {
        return array_all($stmts, static fn (Stmt $stmt): bool => $stmt instanceof Expression && $stmt->expr instanceof Throw_);
    }

    /**
     * @param Param $param A parameter.
     *
     * @return string Its name.
     */
    private static function name(Param $param): string
    {
        return $param->var instanceof Variable && is_string($param->var->name)
            ? $param->var->name
            : '?';
    }
}
