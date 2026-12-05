<?php

declare(strict_types=1);

namespace Gates\Application;

use Gates\Domain\WiredObject;

use function array_any;
use function array_map;
use function implode;
use function ksort;
use function lcfirst;
use function str_ends_with;
use function strrpos;
use function substr;

/**
 * Reads constructor graphs for the exported services one generated method can
 * build for every module (#392): whether a node is a composite service, the
 * roots its graph reads (each by the parameter name a `<M>Exports` method
 * gives it) and its shape, the same for every consumer or the service stays
 * built in place.
 */
final readonly class ExportedGraphs
{
    /**
     * @param WiredObject $wiredObject A node of a graph.
     *
     * @return bool Whether it is a service built from another built service: a factory's product, a root or a leaf
     *              is none.
     */
    public function composite(WiredObject $wiredObject): bool
    {
        return $wiredObject->root === ''
            && $wiredObject->method === ''
            && array_any($wiredObject->arguments, static fn (WiredObject $wiredObject): bool => $wiredObject->root === '');
    }

    /**
     * @param WiredObject $wiredObject A node of a graph.
     *
     * @return string Its shape: each class, factory method and root (by parameter name and type) it is built from;
     *                empty when a generated method cannot build it, because it reads a plugin list or two of its roots
     *                would take one parameter name.
     */
    public function shape(WiredObject $wiredObject): string
    {
        if ($this->roots($wiredObject) === null) {
            return '';
        }

        return $this->shaped($wiredObject);
    }

    /**
     * @param WiredObject $wiredObject A node of a graph.
     *
     * @return array<string, WiredObject>|null The roots it reads, each once, by parameter name, in name order; null
     *                                         when it reads a plugin list, or two roots would take one name.
     */
    public function roots(WiredObject $wiredObject): ?array
    {
        $roots = $this->collected($wiredObject, []);

        if ($roots === null) {
            return null;
        }

        ksort($roots);

        return $roots;
    }

    /**
     * @param WiredObject $wiredObject A root node.
     *
     * @return string The parameter a `<M>Exports` method takes it as: its type's short name without `Interface`,
     *                first letter lower (`RequestFactoryInterface` gives `requestFactory`), as Rector names a parameter
     *                for its type (#411); the web and console sides name a root alike.
     */
    public function parameter(WiredObject $wiredObject): string
    {
        $position = strrpos($wiredObject->class, '\\');
        $short = $position === false
            ? $wiredObject->class
            : substr($wiredObject->class, $position + 1);

        return lcfirst(str_ends_with($short, 'Interface') ? substr($short, 0, -9) : $short);
    }

    /**
     * @param WiredObject $wiredObject A node of a graph.
     *
     * @return string Its shape, the roots by parameter name.
     */
    private function shaped(WiredObject $wiredObject): string
    {
        if ($wiredObject->root !== '') {
            return '$' . $this->parameter($wiredObject) . ':' . $wiredObject->class;
        }

        $arguments = array_map($this->shaped(...), $wiredObject->arguments);

        return $wiredObject->class . '->' . $wiredObject->method . '(' . implode(',', $arguments) . ')';
    }

    /**
     * @param WiredObject                $wiredObject A root node.
     * @param array<string, WiredObject> $roots       The roots found so far, by parameter name.
     *
     * @return array<string, WiredObject>|null Those and it; null when another root already takes its name.
     */
    private function withRoot(WiredObject $wiredObject, array $roots): ?array
    {
        $name = $this->parameter($wiredObject);
        $known = $roots[$name] ?? $wiredObject;

        return $known->root === $wiredObject->root && $known->class === $wiredObject->class
            ? [...$roots, $name => $wiredObject]
            : null;
    }

    /**
     * @param WiredObject                     $wiredObject A node of a graph.
     * @param array<string, WiredObject>|null $roots       The roots found so far, by parameter name.
     *
     * @return array<string, WiredObject>|null Those and its own; null once a plugin list or a name clash is found.
     */
    private function collected(WiredObject $wiredObject, ?array $roots): ?array
    {
        if ($roots === null || $wiredObject->root === WiredObject::TAGGED) {
            return null;
        }

        if ($wiredObject->root !== '') {
            return $this->withRoot($wiredObject, $roots);
        }

        foreach ($wiredObject->arguments as $argument) {
            $roots = $this->collected($argument, $roots);
        }

        return $roots;
    }
}
