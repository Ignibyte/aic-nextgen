<?php

declare(strict_types=1);

namespace Gates\Application;

use AIC\Controller\Contracts\Api;
use AIC\Controller\Contracts\Command;
use AIC\Controller\Contracts\Job;
use AIC\Controller\Contracts\Page;
use Gates\Domain\ContextClass;
use Gates\Domain\ContextEntry;
use Gates\Domain\WiredModule;
use Gates\Domain\WiredObject;
use InvalidArgumentException;

use function array_filter;
use function array_keys;
use function array_map;
use function is_a;
use function lcfirst;
use function var_export;

/**
 * Writes one module's own generated classes that are built from a context
 * (#92, #93), each only when the module has something for it: by kind suffix,
 * `Routes` with `Handlers` (and `HandlersPart2` on, #126, with the
 * `HandlerServices` the parts share, #257), `Middleware`, `Commands` and
 * `Jobs`.
 */
final readonly class ModuleClassSource
{
    /**
     * @param ContextClassSource $contextClassSource The classes built from a context.
     * @param RoutesSource       $routesSource       The routes.
     * @param WiringContexts     $wiringContexts     The two sides' roots.
     * @param HandlerParts       $handlerParts       The handlers, split to fit (#126).
     * @param ModuleLayerClasses $moduleLayerClasses Its middleware and blocks classes.
     */
    public function __construct(
        private ContextClassSource $contextClassSource = new ContextClassSource(),
        private RoutesSource $routesSource = new RoutesSource(),
        private WiringContexts $wiringContexts = new WiringContexts(),
        private HandlerParts $handlerParts = new HandlerParts(),
        private ModuleLayerClasses $moduleLayerClasses = new ModuleLayerClasses(),
    ) {
    }

    /**
     * @param WiredModule             $wiredModule  A module, wired.
     * @param list<list<WiredObject>> $sharedChunks The handler services several modules build alike (#414).
     *
     * @throws InvalidArgumentException When one of its classes would not fit the gates.
     *
     * @return array<string, string> Each class's source, by kind suffix.
     */
    public function files(WiredModule $wiredModule, array $sharedChunks = []): array
    {
        $files = array_map(
            fn (ContextClass $contextClass): string => $this->contextClassSource->source($wiredModule->module, $contextClass),
            $this->contextClasses($wiredModule, $sharedChunks),
        );

        return $wiredModule->controllers === []
            ? $files
            : [
                ...$files,
                ...$this->handlerParts->services($wiredModule, $this->controllerEntries($wiredModule), $sharedChunks),
                ...$this->routesSource->module($wiredModule->module),
            ];
    }

    /**
     * @param WiredModule             $wiredModule  A module, wired.
     * @param list<list<WiredObject>> $sharedChunks The handler services several modules build alike (#414).
     *
     * @return list<string> The kind suffixes of its classes that read no root, so take no context (`Jobs`).
     */
    public function rootless(WiredModule $wiredModule, array $sharedChunks = []): array
    {
        $rootless = array_filter(
            $this->contextClasses($wiredModule, $sharedChunks),
            static fn (ContextClass $contextClass): bool => !$contextClass->readsRoots(),
        );

        return array_keys($rootless);
    }

    /**
     * @param WiredModule $wiredModule A module, wired.
     *
     * @throws InvalidArgumentException When one controller alone does not fit a class.
     *
     * @return list<WiredObject> The services its handler parts would build in `<M>HandlerServices`, a service after
     *                           those it takes.
     */
    public function hoisted(WiredModule $wiredModule): array
    {
        return $wiredModule->controllers === []
            ? []
            : $this->handlerParts->hoisted($wiredModule, $this->controllerEntries($wiredModule));
    }

    /**
     * @param WiredModule             $wiredModule  A module, wired.
     * @param list<list<WiredObject>> $sharedChunks The handler services several modules build alike (#414).
     *
     * @return array<string, ContextClass> Its classes built from a context, by kind suffix, each when it has some.
     */
    private function contextClasses(WiredModule $wiredModule, array $sharedChunks): array
    {
        return [
            ...$this->handlers($wiredModule, $sharedChunks),
            ...$this->moduleLayerClasses->middleware($wiredModule),
            ...$this->moduleLayerClasses->blocks($wiredModule),
            ...$this->byName($wiredModule, 'Commands', $wiredModule->commands, Command::class),
            ...$this->byName($wiredModule, 'Jobs', $wiredModule->jobs, Job::class),
            ...$this->moduleLayerClasses->sockets($wiredModule),
        ];
    }

    /**
     * @param WiredModule             $wiredModule  A module, wired.
     * @param list<list<WiredObject>> $sharedChunks The handler services several modules build alike (#414).
     *
     * @return array<string, ContextClass> Its handlers, in as many parts as they need, when it has routes.
     */
    private function handlers(WiredModule $wiredModule, array $sharedChunks): array
    {
        return $wiredModule->controllers === []
            ? []
            : $this->handlerParts->parts($wiredModule, $this->controllerEntries($wiredModule), $sharedChunks);
    }

    /**
     * @param WiredModule $wiredModule A module, wired.
     *
     * @return list<ContextEntry> Its controllers' entries, each with what its routes need (#304).
     */
    private function controllerEntries(WiredModule $wiredModule): array
    {
        $needs = $wiredModule->module->needs();

        return array_map(
            fn (WiredObject $wiredObject): ContextEntry => $this->controllerEntry($wiredObject, $needs),
            $wiredModule->controllers,
        );
    }

    /**
     * @param WiredObject           $wiredObject A route's controller.
     * @param array<string, string> $needs       What each handler's routes need (#304), by handler.
     *
     * @return ContextEntry Its entry: keyed by its class, wrapped by its kind, with its need.
     */
    private function controllerEntry(WiredObject $wiredObject, array $needs): ContextEntry
    {
        $class = $wiredObject->class;

        return new ContextEntry($this->short($class) . '::class', $wiredObject, $this->kind($class), $needs[$class] ?? '');
    }

    /**
     * @param WiredModule                $wiredModule A module, wired.
     * @param string                     $kind        `Commands` or `Jobs`.
     * @param array<string, WiredObject> $byName      Its commands or jobs, by name.
     * @param class-string               $type        `Command` or `Job`.
     *
     * @return array<string, ContextClass> Its `<M>Commands` or `<M>Jobs`, when it has some.
     */
    private function byName(WiredModule $wiredModule, string $kind, array $byName, string $type): array
    {
        if ($byName === []) {
            return [];
        }

        $entries = [];

        foreach ($byName as $name => $wiredObject) {
            $entries[] = new ContextEntry(var_export($name, true), $wiredObject);
        }

        $contextClass = new ContextClass(
            $wiredModule->module->studlyName() . $kind,
            $this->wiringContexts->console(),
            'byName',
            'array<string, ' . $this->short($type) . '>',
            "The module's " . lcfirst($kind) . ' by name.',
            [$type],
            $entries,
        );

        return [$kind => $contextClass];
    }

    /**
     * @param string $class A controller.
     *
     * @return string The context method that wraps its kind.
     */
    private function kind(string $class): string
    {
        return match (true) {
            is_a($class, Page::class, true) => 'page',
            is_a($class, Api::class, true) => 'api',
            default => 'stream',
        };
    }

    /**
     * @param string $class A class name.
     *
     * @return string Its short name.
     */
    private function short(string $class): string
    {
        return (new PhpClassFile())->short($class);
    }
}
