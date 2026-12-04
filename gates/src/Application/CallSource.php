<?php

declare(strict_types=1);

namespace Gates\Application;

use Gates\Domain\WiredObject;
use Gates\Domain\WiringRoots;
use InvalidArgumentException;

use function array_key_exists;
use function array_map;
use function array_slice;
use function implode;
use function in_array;
use function lcfirst;
use function ltrim;
use function sprintf;
use function str_contains;
use function str_repeat;
use function strlen;
use function substr;

/**
 * Writes the code that builds one wired object in generated wiring (#93):
 * `new X(...)` with its arguments as locals, roots of the context, plugin
 * lists or services built in place, on one line when it fits and one argument
 * per line when not, and a factory's product as a call on the factory.
 */
final readonly class CallSource
{
    /**
     * The widest line PHPCS allows.
     */
    private const int LINE_LIMIT = 140;

    /**
     * The longest service built in place; a longer one, or one used twice, is built into a local.
     */
    private const int INLINE_LIMIT = 60;

    /**
     * @param PhpClassFile $phpClassFile Shortens class names.
     */
    public function __construct(
        private PhpClassFile $phpClassFile = new PhpClassFile(),
    ) {
    }

    /**
     * @param string                $name        The local's name.
     * @param WiredObject           $wiredObject The service.
     * @param array<string, string> $locals      The local's name by class.
     * @param WiringRoots           $wiringRoots The side's context.
     *
     * @throws InvalidArgumentException When a factory product has no factory receiver.
     *
     * @return string Its assignment: `new X(...)`, or the factory's method for a factory's product.
     */
    public function statement(string $name, WiredObject $wiredObject, array $locals, WiringRoots $wiringRoots): string
    {
        return $this->fitted('        ' . $name . ' = ', $wiredObject, $locals, $wiringRoots, ';');
    }

    /**
     * `new X(...)`, or a factory's product `(new F(...))->method()`, on one line when it fits, else the
     * construction's arguments one per line (#313: a factory of four roots overran the line).
     *
     * @param string                $prefix      What comes before it on its line, its indent included.
     * @param WiredObject           $wiredObject The service.
     * @param array<string, string> $locals      The local's name by class.
     * @param WiringRoots           $wiringRoots The side's context.
     * @param string                $suffix      What comes after it.
     *
     * @throws InvalidArgumentException When a factory product has no factory receiver.
     *
     * @return string The code.
     */
    public function fitted(
        string $prefix,
        WiredObject $wiredObject,
        array $locals,
        WiringRoots $wiringRoots,
        string $suffix,
    ): string {
        if ($wiredObject->method === '') {
            return $this->fit($prefix, $wiredObject, $locals, $wiringRoots, $suffix);
        }

        $factory = $wiredObject->arguments[0] ?? throw new InvalidArgumentException(
            'A factory product has no factory receiver: ' . $wiredObject->class,
        );
        // A factory an exported service's module builds once (#392) is itself a call, needing no brackets.
        $head = match (true) {
            array_key_exists($factory->class, $locals) => $prefix . $locals[$factory->class],
            $factory->method === '' => $this->fit($prefix . '(', $factory, $locals, $wiringRoots, ')'),
            default => $this->fitted($prefix, $factory, $locals, $wiringRoots, ''),
        };

        return $this->called($prefix, $head, $wiredObject->method, $this->methodArguments($wiredObject, $locals, $wiringRoots), $suffix);
    }

    /**
     * @param WiredObject           $wiredObject A service.
     * @param array<string, string> $locals      The local's name by class.
     * @param WiringRoots           $wiringRoots The side's context.
     *
     * @throws InvalidArgumentException When a factory product has no factory receiver.
     *
     * @return string It built in place, on one line: `new X(...)`, or the factory's method on the factory.
     */
    public function inline(WiredObject $wiredObject, array $locals, WiringRoots $wiringRoots): string
    {
        if ($wiredObject->method !== '') {
            $factory = $wiredObject->arguments[0] ?? throw new InvalidArgumentException(
                'A factory product has no factory receiver: ' . $wiredObject->class,
            );
            $built = $this->inline($factory, $locals, $wiringRoots);
            $receiver = $locals[$factory->class] ?? ($factory->method === '' ? '(' . $built . ')' : $built);

            return $receiver . $this->call($wiredObject, $locals, $wiringRoots);
        }

        $arguments = array_map(
            fn (WiredObject $wiredObject): string => $this->expression($wiredObject, $locals, $wiringRoots),
            $wiredObject->arguments,
        );

        return 'new ' . $this->phpClassFile->short($wiredObject->class) . '(' . implode(', ', $arguments) . ')';
    }

    /**
     * `new X(...)` on one line when it fits, else one argument per line.
     *
     * @param string                $prefix      What comes before it on its line, its indent included.
     * @param WiredObject           $wiredObject The class built.
     * @param array<string, string> $locals      The local's name by class.
     * @param WiringRoots           $wiringRoots The side's context.
     * @param string                $suffix      What comes after it.
     *
     * @throws InvalidArgumentException When a factory product has no factory receiver.
     *
     * @return string The code.
     */
    public function fit(
        string $prefix,
        WiredObject $wiredObject,
        array $locals,
        WiringRoots $wiringRoots,
        string $suffix,
    ): string {
        $arguments = array_map(
            fn (WiredObject $wiredObject): string => $this->expression($wiredObject, $locals, $wiringRoots),
            $wiredObject->arguments,
        );
        $call = 'new ' . $this->phpClassFile->short($wiredObject->class);
        $line = $prefix . $call . '(' . implode(', ', $arguments) . ')' . $suffix;

        if (strlen($line) <= self::LINE_LIMIT || $arguments === []) {
            return $line;
        }

        $indent = str_repeat(' ', strlen($prefix) - strlen(ltrim($prefix)) + 4);

        return $prefix . $call . "(\n" . $indent . implode(",\n" . $indent, $arguments) . ",\n" . substr($indent, 4) . ')' . $suffix;
    }

    /**
     * Build a service whose arguments are placed: in place when it is used once and short, else into a local. The
     * context classes and a module's `<M>Exports` (#392) place their services alike.
     *
     * @param WiredObject                                              $wiredObject A service.
     * @param array{array<string, string>, list<string>, list<string>} $state       The local's name by class, the
     *                                                                              statements and the classes named,
     *                                                                              so far.
     * @param int                                                      $uses        How many times the graph builds
     *                                                                              its class.
     * @param WiringRoots                                              $wiringRoots The side's context.
     * @param string                                                   $module      The module's name, for a refusal.
     *
     * @throws InvalidArgumentException When a factory product has no factory receiver, or two locals share a name.
     *
     * @return array{array<string, string>, list<string>, list<string>} The state, the service placed.
     */
    public function placement(
        WiredObject $wiredObject,
        array $state,
        int $uses,
        WiringRoots $wiringRoots,
        string $module,
    ): array {
        [$locals, $statements, $named] = $state;
        $named = $wiredObject->method === ''
            ? [...$named, $wiredObject->class]
            : $named;

        if ($uses < 2 && strlen($this->inline($wiredObject, $locals, $wiringRoots)) <= self::INLINE_LIMIT) {
            return [$locals, $statements, $named];
        }

        $name = $this->localName($wiredObject, $locals, $module);
        $locals[$wiredObject->class] = $name;

        return [$locals, [...$statements, $this->statement($name, $wiredObject, $locals, $wiringRoots)], $named];
    }

    /**
     * @param WiredObject           $wiredObject A service built into a local.
     * @param array<string, string> $locals      The local's name by class, so far.
     * @param string                $module      The module's name, for the refusal.
     *
     * @throws InvalidArgumentException When another class already has the name.
     *
     * @return string Its local's name: its short class name, first letter lower case.
     */
    public function localName(WiredObject $wiredObject, array $locals, string $module): string
    {
        $name = '$' . lcfirst($this->phpClassFile->short($wiredObject->class));

        if (in_array($name, $locals, true)) {
            throw new InvalidArgumentException(sprintf('module %s: two wired classes are named %s; rename one.', $module, $name));
        }

        return $name;
    }

    /**
     * @param string       $prefix    What comes before the call on its line, its indent included.
     * @param string       $head      The receiver, after the prefix.
     * @param string       $method    The method called.
     * @param list<string> $arguments Its arguments, as code.
     * @param string       $suffix    What comes after it.
     *
     * @return string The call on one line when it fits, else its arguments one per line (#392).
     */
    private function called(string $prefix, string $head, string $method, array $arguments, string $suffix): string
    {
        $line = $head . '->' . $method . '(' . implode(', ', $arguments) . ')' . $suffix;

        if (str_contains($line, "\n") || strlen($line) <= self::LINE_LIMIT || $arguments === []) {
            return $line;
        }

        $indent = str_repeat(' ', strlen($prefix) - strlen(ltrim($prefix)));
        $inner = "\n" . $indent . '    ';

        return $head . '->' . $method . '(' . $inner . implode(',' . $inner, $arguments) . ",\n" . $indent . ')' . $suffix;
    }

    /**
     * @param WiredObject           $wiredObject A factory's product.
     * @param array<string, string> $locals      The local's name by class.
     * @param WiringRoots           $wiringRoots The side's context.
     *
     * @throws InvalidArgumentException When a factory product has no factory receiver.
     *
     * @return string The call on the factory: its method, with the roots an exported service's method takes (#392).
     */
    private function call(WiredObject $wiredObject, array $locals, WiringRoots $wiringRoots): string
    {
        return '->' . $wiredObject->method . '(' . implode(', ', $this->methodArguments($wiredObject, $locals, $wiringRoots)) . ')';
    }

    /**
     * @param WiredObject           $wiredObject A factory's product.
     * @param array<string, string> $locals      The local's name by class.
     * @param WiringRoots           $wiringRoots The side's context.
     *
     * @throws InvalidArgumentException When a factory product has no factory receiver.
     *
     * @return list<string> The roots its factory's method takes, as code: an exported service's (#392); none else.
     */
    private function methodArguments(WiredObject $wiredObject, array $locals, WiringRoots $wiringRoots): array
    {
        return array_map(
            fn (WiredObject $wiredObject): string => $this->expression($wiredObject, $locals, $wiringRoots),
            array_slice($wiredObject->arguments, 1),
        );
    }

    /**
     * @param WiredObject           $wiredObject An argument.
     * @param array<string, string> $locals      The local's name by class.
     * @param WiringRoots           $wiringRoots The side's context.
     *
     * @throws InvalidArgumentException When a factory product has no factory receiver.
     *
     * @return string It as code: a local, a root from the context, a plugin list, or the service built in place.
     */
    private function expression(WiredObject $wiredObject, array $locals, WiringRoots $wiringRoots): string
    {
        $context = '$this->' . $wiringRoots->property . '->';

        return match ($wiredObject->root) {
            '' => $locals[$wiredObject->class] ?? $this->inline($wiredObject, $locals, $wiringRoots),
            WiredObject::TAGGED => $context . 'tagged(' . $this->phpClassFile->short($wiredObject->class) . '::class)',
            default => $context . $wiredObject->root . '()',
        };
    }
}
