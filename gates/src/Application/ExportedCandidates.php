<?php

declare(strict_types=1);

namespace Gates\Application;

use AIC\Module\Contracts\ModuleSection;
use Gates\Domain\WiredModule;
use Gates\Domain\WiredObject;

use function array_any;
use function array_values;
use function class_exists;
use function count;
use function interface_exists;
use function is_a;
use function str_starts_with;

/**
 * Finds the exported services one generated method can build for every
 * module that takes them (#392): a composite service its module exports, or
 * the module's own class bound to an exported interface, or the composite
 * module factory that makes an exported product, whose graph has one shape
 * wherever it is built and reads no plugin list.
 */
final readonly class ExportedCandidates
{
    /**
     * @param ExportedGraphs $exportedGraphs Reads the graphs.
     */
    public function __construct(
        private ExportedGraphs $exportedGraphs = new ExportedGraphs(),
    ) {
    }

    /**
     * @param list<WiredModule> $wiredModules The modules in build order, wired.
     *
     * @return array<string, WiredObject> The graph of each exported composite one method can build: its graph has
     *                                    one shape wherever it is built, and a method can take its roots.
     */
    public function graphs(array $wiredModules): array
    {
        $shapes = [];
        $owners = $this->owners($wiredModules);

        foreach ($wiredModules as $wiredModule) {
            foreach (self::entries($wiredModule) as $entry) {
                $shapes = $this->shapes($entry, $owners, $shapes);
            }
        }

        $graphs = [];

        foreach ($shapes as $class => $byShape) {
            $graphs = [...$graphs, ...self::single($class, $byShape)];
        }

        return $graphs;
    }

    /**
     * @param list<WiredModule> $wiredModules The modules.
     *
     * @return array<string, list<string>> What each module exports, by its namespace.
     */
    private function owners(array $wiredModules): array
    {
        $owners = [];

        foreach ($wiredModules as $wiredModule) {
            $owners[$wiredModule->module->namespace] = $wiredModule->module->entries(ModuleSection::Exports);
        }

        return $owners;
    }

    /**
     * @param string                      $class  A built class.
     * @param array<string, list<string>> $owners What each module exports, by its namespace.
     *
     * @return bool Whether the module it is in exports it, or an interface or parent it is built for: a binding
     *              wires an exported interface (`ChatDesk`) with the module's own class.
     */
    private function exported(string $class, array $owners): bool
    {
        foreach ($owners as $namespace => $exports) {
            if (str_starts_with($class, $namespace)) {
                return array_any(
                    $exports,
                    static fn (string $export): bool => (class_exists($export) || interface_exists($export)) && is_a($class, $export, true),
                );
            }
        }

        return false;
    }

    /**
     * @param WiredObject                               $wiredObject A node; its arguments are searched, not it.
     * @param array<string, list<string>>               $owners      What each module exports, by its namespace.
     * @param array<string, array<string, WiredObject>> $shapes      The exported composites found so far: each graph by
     *                                                               shape, by class.
     *
     * @return array<string, array<string, WiredObject>> Those and the ones under this node.
     */
    private function shapes(WiredObject $wiredObject, array $owners, array $shapes): array
    {
        foreach ($wiredObject->arguments as $argument) {
            foreach ($this->candidates($argument, $owners) as $candidate) {
                $shapes[$candidate->class][$this->exportedGraphs->shape($candidate)] ??= $candidate;
            }

            $shapes = $this->shapes($argument, $owners, $shapes);
        }

        return $shapes;
    }

    /**
     * @param WiredObject                 $wiredObject An argument.
     * @param array<string, list<string>> $owners      What each module exports, by its namespace.
     *
     * @return list<WiredObject> What of it one method can build for every module: it, when it is an exported
     *                           composite; the factory that makes it, when it is an exported factory's product.
     */
    private function candidates(WiredObject $wiredObject, array $owners): array
    {
        if (!$this->exported($wiredObject->class, $owners)) {
            return [];
        }

        $factory = $wiredObject->method === ''
            ? $wiredObject
            : $wiredObject->arguments[0] ?? $wiredObject;

        return $this->exportedGraphs->composite($factory)
            ? [$factory]
            : [];
    }

    /**
     * @param string                     $class   An exported composite.
     * @param array<string, WiredObject> $byShape Its graphs, by shape.
     *
     * @return array<string, WiredObject> Its graph by class, when it has one shape a method can build; else none.
     */
    private static function single(string $class, array $byShape): array
    {
        $graphs = [];

        foreach (count($byShape) === 1 ? $byShape : [] as $shape => $graph) {
            $graphs = $shape === ''
                ? $graphs
                : [$class => $graph];
        }

        return $graphs;
    }

    /**
     * @param WiredModule $wiredModule A module, wired.
     *
     * @return list<WiredObject> Every entry it wires, on both sides.
     */
    private static function entries(WiredModule $wiredModule): array
    {
        return [
            ...$wiredModule->controllers,
            ...$wiredModule->middleware,
            ...$wiredModule->blocks,
            ...array_values($wiredModule->commands),
            ...array_values($wiredModule->jobs),
            ...array_values($wiredModule->sockets),
        ];
    }
}
