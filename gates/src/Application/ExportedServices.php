<?php

declare(strict_types=1);

namespace Gates\Application;

use Gates\Domain\ExportedWiring;
use Gates\Domain\ServicesMethod;
use Gates\Domain\WiredModule;
use Gates\Domain\WiredObject;

use function array_filter;
use function array_key_exists;
use function array_keys;
use function array_map;
use function array_unique;
use function array_values;
use function count;
use function lcfirst;

/**
 * Builds each composite service a module exports in one place (#392). A
 * module that takes another's exported service would otherwise build its whole
 * graph in its own wiring, line for line as the owner does, which gate:14
 * finds as a clone. Each such service whose graph has one shape everywhere and
 * reads no plugin list gets a method of its module's generated `<M>Exports`
 * (in parts that fit PHPMD), which takes the roots it reads; every graph that
 * holds the service, the owner's own included, calls that method instead.
 */
final readonly class ExportedServices
{
    /**
     * The most methods one services class holds.
     */
    private const int PART_METHODS = 8;

    /**
     * The most classes one services class names, leaving room under PHPMD's coupling of 15 for the exceptions.
     */
    private const int PART_CLASSES = 12;

    /**
     * @param ExportedGraphs     $exportedGraphs     Reads the graphs.
     * @param PhpClassFile       $phpClassFile       Shortens class names.
     * @param ExportedCandidates $exportedCandidates Finds what one method can build.
     */
    public function __construct(
        private ExportedGraphs $exportedGraphs = new ExportedGraphs(),
        private PhpClassFile $phpClassFile = new PhpClassFile(),
        private ExportedCandidates $exportedCandidates = new ExportedCandidates(),
    ) {
    }

    /**
     * @param list<WiredModule> $wiredModules The modules in build order, wired.
     *
     * @return ExportedWiring Their graphs calling the services classes, and those classes' methods.
     */
    public function wiring(array $wiredModules): ExportedWiring
    {
        $graphs = $this->exportedCandidates->graphs($wiredModules);
        $placed = $this->placed($wiredModules, $graphs);
        $modules = array_map(fn (WiredModule $wiredModule): WiredModule => $this->module($wiredModule, $placed), $wiredModules);

        return new ExportedWiring($modules, $this->methods($placed, $graphs));
    }

    /**
     * @param array<string, array{string, string, string}> $placed Each placed service's module, services class and method.
     * @param array<string, WiredObject>                   $graphs The graph of each.
     *
     * @return list<ServicesMethod> The services classes' methods, in placement order.
     */
    private function methods(array $placed, array $graphs): array
    {
        $methods = [];

        foreach ($placed as $class => [$module, $servicesClass, $name]) {
            $built = $this->rewritten($graphs[$class], $placed, false);
            $parameters = array_map(
                static fn (WiredObject $wiredObject): string => $wiredObject->class,
                $this->exportedGraphs->roots($built) ?? [],
            );
            $methods[] = new ServicesMethod($module, $servicesClass, $name, $parameters, $built);
        }

        return $methods;
    }

    /**
     * @param list<WiredModule>          $wiredModules The modules in build order.
     * @param array<string, WiredObject> $graphs       The graph of each exported composite one method can build.
     *
     * @return array<string, array{string, string, string}> Each one's module, services class and method, by class,
     *                                                      by module and the order the graphs met them.
     */
    private function placed(array $wiredModules, array $graphs): array
    {
        $placed = [];

        foreach ($wiredModules as $wiredModule) {
            $module = $wiredModule->module;
            $exported = $this->distinct(array_values(array_filter(
                array_keys($graphs),
                $module->owns(...),
            )));
            $placed = [...$placed, ...$this->parts($module->name, $module->studlyName(), $exported, $graphs)];
        }

        return $placed;
    }

    /**
     * @param list<string> $classes A module's exported classes.
     *
     * @return list<string> Them, but a class whose short name an earlier one has, which stays built in place: one
     *                      services class cannot hold two methods of one name.
     */
    private function distinct(array $classes): array
    {
        $distinct = [];

        foreach ($classes as $class) {
            $distinct[lcfirst($this->phpClassFile->short($class))] ??= $class;
        }

        return array_values($distinct);
    }

    /**
     * @param string                     $module  The module's name.
     * @param string                     $studly  Its studly name.
     * @param list<string>               $classes Its exported composites one method can build, in export order, each
     *                                            short name once.
     * @param array<string, WiredObject> $graphs  Their graphs.
     *
     * @return array<string, array{string, string, string}> Each one's module, services class and method, by class: a
     *                                                      part holds at most eight methods naming twelve classes.
     */
    private function parts(string $module, string $studly, array $classes, array $graphs): array
    {
        $placed = [];
        $packing = [1, [], 0];

        foreach ($classes as $class) {
            $packing = $this->packed($packing, $this->classNames($graphs[$class]));
            $placed[$class] = [$module, $this->servicesClass($studly, $packing[0]), lcfirst($this->phpClassFile->short($class))];
        }

        return $placed;
    }

    /**
     * @param array{int, list<string>, int} $packing    The part so far: its number, the classes it names, its methods.
     * @param list<string>                  $classNames The classes the next method names.
     *
     * @return array{int, list<string>, int} The part the next method goes in, with it: this one while it fits.
     */
    private function packed(array $packing, array $classNames): array
    {
        [$part, $named, $methods] = $packing;
        $wider = array_values(array_unique([...$named, ...$classNames]));
        $fits = $methods === 0 || ($methods < self::PART_METHODS && count($wider) <= self::PART_CLASSES);

        return $fits
            ? [$part, $wider, $methods + 1]
            : [$part + 1, $classNames, 1];
    }

    /**
     * @param string $studly The module's studly name.
     * @param int    $part   The part's number.
     *
     * @return string The services class of that part, fully qualified: `<M>Exports`, then `<M>ExportsPart2` on.
     */
    private function servicesClass(string $studly, int $part): string
    {
        return 'App\\Generated\\' . $studly . 'Exports' . ($part === 1 ? '' : 'Part' . $part);
    }

    /**
     * @param WiredObject $wiredObject A graph.
     *
     * @return list<string> The classes building it names, at most: each built class and each root's class.
     */
    private function classNames(WiredObject $wiredObject): array
    {
        $classes = [$wiredObject->class];

        foreach ($wiredObject->arguments as $argument) {
            $classes = [...$classes, ...$this->classNames($argument)];
        }

        return array_values(array_unique($classes));
    }

    /**
     * @param WiredModule                                  $wiredModule A module, wired.
     * @param array<string, array{string, string, string}> $placed      Each placed service's module, services class and method.
     *
     * @return WiredModule It, each graph calling the services classes.
     */
    private function module(WiredModule $wiredModule, array $placed): WiredModule
    {
        $entry = fn (WiredObject $wiredObject): WiredObject => $this->rewritten($wiredObject, $placed, false);

        return new WiredModule(
            $wiredModule->module,
            array_map($entry, $wiredModule->controllers),
            array_map($entry, $wiredModule->middleware),
            array_map($entry, $wiredModule->commands),
            array_map($entry, $wiredModule->jobs),
            array_map($entry, $wiredModule->blocks),
            array_map($entry, $wiredModule->sockets),
        );
    }

    /**
     * @param WiredObject                                  $wiredObject A node.
     * @param array<string, array{string, string, string}> $placed      Each placed service's module, services class and method.
     * @param bool                                         $call        Whether the node itself becomes a call when placed;
     *                                                                  an entry and a method's own graph do not.
     *
     * @return WiredObject It, each placed service under it a call on its services class.
     */
    private function rewritten(WiredObject $wiredObject, array $placed, bool $call): WiredObject
    {
        $arguments = array_map(
            fn (WiredObject $wiredObject): WiredObject => $this->rewritten($wiredObject, $placed, true),
            $wiredObject->arguments,
        );
        $rebuilt = new WiredObject($wiredObject->class, $wiredObject->root, $arguments, $wiredObject->method, $wiredObject->built);

        if (
            !$call
            || !array_key_exists($wiredObject->class, $placed)
            || !$this->exportedGraphs->composite($wiredObject)
        ) {
            return $rebuilt;
        }

        [, $servicesClass, $name] = $placed[$wiredObject->class];
        $roots = array_values($this->exportedGraphs->roots($rebuilt) ?? []);

        return new WiredObject($wiredObject->class, '', [new WiredObject($servicesClass, '', []), ...$roots], $name, $rebuilt);
    }
}
