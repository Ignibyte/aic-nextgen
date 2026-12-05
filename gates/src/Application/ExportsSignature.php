<?php

declare(strict_types=1);

namespace Gates\Application;

use function array_filter;
use function array_keys;
use function array_map;
use function array_values;
use function class_exists;
use function implode;
use function interface_exists;
use function max;
use function str_pad;
use function strlen;

/**
 * Writes the roots a generated `<M>Exports` method takes (#392): its
 * parameter list, the aligned `@param` lines, and the classes they name.
 */
final readonly class ExportsSignature
{
    /**
     * PHPCS's line limit, as CallSource's.
     */
    private const int LINE_LIMIT = 140;

    /**
     * @param PhpClassFile $phpClassFile Shortens class names.
     */
    public function __construct(
        private PhpClassFile $phpClassFile = new PhpClassFile(),
    ) {
    }

    /**
     * @param array<string, string> $parameters Each root's type, by parameter name.
     *
     * @return string Their `@param` lines and the blank line after them, aligned; empty when there are none.
     */
    public function docs(array $parameters): string
    {
        if ($parameters === []) {
            return '';
        }

        $types = array_map($this->typeName(...), $parameters);
        $width = max(array_map(strlen(...), $types));
        $nameWidth = max(array_map(static fn (string $name): int => strlen($name) + 1, array_keys($parameters)));
        $lines = [];

        foreach ($types as $name => $type) {
            $lines[] = '     * @param ' . str_pad($type, $width) . ' ' . str_pad('$' . $name, $nameWidth) . ' A root it is built from.';
        }

        return implode("\n", $lines) . "\n     *\n";
    }

    /**
     * @param string                $head       The method's line up to its name, `    public function client`.
     * @param array<string, string> $parameters Each root's type, by parameter name.
     * @param string                $type       Its return type, as the method names it.
     *
     * @return string The parameter list, the return type and the opening brace: on the head's line with the brace below
     *                it, or, past PHPCS's line limit, one root per line and the brace after the return type (#408).
     */
    public function signature(string $head, array $parameters, string $type): string
    {
        $parts = [];

        foreach ($parameters as $name => $parameterType) {
            $parts[] = $this->typeName($parameterType) . ' $' . $name;
        }

        $line = '(' . implode(', ', $parts) . '): ' . $type;

        return $parts === [] || strlen($head . $line) <= self::LINE_LIMIT
            ? $line . "\n    {"
            : "(\n        " . implode(",\n        ", $parts) . ",\n    ): " . $type . ' {';
    }

    /**
     * @param array<string, string> $parameters Each root's type, by parameter name.
     *
     * @return list<string> The classes among the types, which the file imports.
     */
    public function classes(array $parameters): array
    {
        return array_values(array_filter($parameters, self::isClass(...)));
    }

    /**
     * @param string $type A root's type.
     *
     * @return string It as the method names it: a class by its short name, a builtin as it is.
     */
    private function typeName(string $type): string
    {
        return self::isClass($type)
            ? $this->phpClassFile->short($type)
            : $type;
    }

    /**
     * @param string $type A root's type.
     *
     * @return bool Whether it is a class or interface, rather than a builtin type.
     */
    private static function isClass(string $type): bool
    {
        return class_exists($type) || interface_exists($type);
    }
}
