<?php

declare(strict_types=1);

namespace Gates\PhpStan;

use AIC\Database\Contracts\Database;
use AIC\Schema\Contracts\Schema;
use InvalidArgumentException;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;

use function getcwd;
use function in_array;
use function is_array;
use function is_file;
use function is_string;
use function realpath;
use function str_starts_with;

/**
 * Whether a call in module code runs SQL (#358): `Database::fetchOne`,
 * `fetchAll` or `execute`, or `Schema::view` outside a migration the app keeps
 * as history. An app opts in by keeping `config/module-sql.php`, which returns
 * the history migrations' class names; with no such file nothing is judged.
 */
final readonly class ModuleSqlCalls
{
    /**
     * The `Database` methods that take SQL text.
     */
    private const array RAW = ['fetchone', 'fetchall', 'execute'];

    /**
     * The modules' folder, with its trailing slash, or empty when the app has not opted in.
     */
    private string $modules;

    /**
     * The migrations that may still create a view, by class name.
     *
     * @var list<string>
     */
    private array $history;

    /**
     * @param string $root The project root; the working directory when empty.
     *
     * @throws InvalidArgumentException When `config/module-sql.php` returns anything but a list of class names.
     */
    public function __construct(string $root = '')
    {
        $base = (string) realpath($root === '' ? (string) getcwd() : $root);
        $history = $base === ''
            ? null
            : self::history($base);
        $this->modules = $history === null
            ? ''
            : $base . '/modules/';
        $this->history = $history ?? [];
    }

    /**
     * @param Expr            $expr  What the method is called on.
     * @param Identifier|Expr $name  The method's name.
     * @param Scope           $scope Where the call is.
     *
     * @return list<IdentifierRuleError> One error when module code calls a method that takes SQL text.
     */
    public function errors(Expr $expr, Identifier|Expr $name, Scope $scope): array
    {
        if (!$this->judged($scope)) {
            return [];
        }

        $type = $scope->getType($expr);
        $method = $name instanceof Identifier
            ? $name->toLowerString()
            : '';

        if (self::takesSql($type, Database::class, $method, self::RAW)) {
            return [self::error(
                'Module code runs no SQL (#358): read and write through EntityStore and EntityQuery, and change the'
                . " schema through Schema's builders; " . Database::class . ' takes SQL text.',
            )];
        }

        if (self::takesSql($type, Schema::class, $method, ['view']) && !$this->inHistory($scope)) {
            return [self::error(
                'A module creates no view (#358): read it as a report (EntityTotals::report()); only a migration'
                . ' config/module-sql.php keeps as history may still call Schema::view().',
            )];
        }

        return [];
    }

    /**
     * @param Scope $scope Where a call is.
     *
     * @return bool Whether the app opted in and the call is in a file under `modules/`.
     */
    private function judged(Scope $scope): bool
    {
        return $this->modules !== '' && str_starts_with((string) realpath($scope->getFile()), $this->modules);
    }

    /**
     * @param Scope $scope Where a call is.
     *
     * @return bool Whether it is in a migration the app keeps as history.
     */
    private function inHistory(Scope $scope): bool
    {
        $classReflection = $scope->getClassReflection();

        return $classReflection !== null && in_array($classReflection->getName(), $this->history, true);
    }

    /**
     * @param Type         $type    What a method is called on.
     * @param class-string $class   An interface whose methods take SQL text.
     * @param string       $method  The method, lower case; empty when it is named by an expression.
     * @param list<string> $methods Those of its methods, lower case.
     *
     * @return bool Whether the call is surely on that interface and to one of those methods, or to a method named at run time.
     */
    private static function takesSql(Type $type, string $class, string $method, array $methods): bool
    {
        return (new ObjectType($class))->isSuperTypeOf($type)->yes() && ($method === '' || in_array($method, $methods, true));
    }

    /**
     * @param string $message What is wrong and what to do.
     *
     * @return IdentifierRuleError The rule's error.
     */
    private static function error(string $message): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)->identifier('aic.moduleSql')->build();
    }

    /**
     * @param string $base The project root.
     *
     * @throws InvalidArgumentException When `config/module-sql.php` returns anything but a list of class names.
     *
     * @return list<string>|null The history migrations' class names; null when the app keeps no such file.
     */
    private static function history(string $base): ?array
    {
        $file = $base . '/config/module-sql.php';

        if (!is_file($file)) {
            return null;
        }

        $listed = require $file;

        if (!is_array($listed)) {
            throw new InvalidArgumentException($file . ' returns the list of migration classes kept as history (#358).');
        }

        $history = [];

        foreach ($listed as $class) {
            if (!is_string($class)) {
                throw new InvalidArgumentException($file . ' returns the list of migration classes kept as history (#358).');
            }

            $history[] = $class;
        }

        return $history;
    }
}
