<?php

declare(strict_types=1);

namespace Gates\Application;

use Gates\Domain\ServicesMethod;
use Gates\Domain\WiredModule;
use Gates\Domain\WiredObject;
use InvalidArgumentException;

use function array_key_exists;
use function array_keys;
use function array_map;
use function preg_replace;
use function substr;

/**
 * Writes the generated module wiring under `generated/` (#92, #93): for each
 * module its own classes, each only when it has something to hold and
 * importing only that module's classes (`<M>Routes`, `<M>Handlers`,
 * `<M>Middleware`, `<M>Commands`, `<M>Jobs`, `<M>Provider`, `<M>Migrations`,
 * `<M>Schedules`, `<M>Prefixes`), and the `<M>Exports` that build each
 * exported composite service once (#392); then the aggregators, each chained in parts
 * so any number of modules fits; then the two facades the kernels take.
 */
final readonly class WiringWriter
{
    /**
     * @param ModuleClassSource    $moduleClassSource    Writes each module's own classes built from a context.
     * @param ModuleDataClasses    $moduleDataClasses    Writes each module's own classes that hold no context.
     * @param AggregateSources     $aggregateSources     Writes the aggregators.
     * @param FacadeSource         $facadeSource         Writes the facades.
     * @param ExportedServices     $exportedServices     Builds each exported composite service in one place (#392).
     * @param ModuleServicesSource $moduleServicesSource Writes the classes that build them.
     * @param SharedHandlerSources $sharedHandlerSources Writes the services several modules build alike (#414).
     */
    public function __construct(
        private ModuleClassSource $moduleClassSource = new ModuleClassSource(),
        private ModuleDataClasses $moduleDataClasses = new ModuleDataClasses(),
        private AggregateSources $aggregateSources = new AggregateSources(),
        private FacadeSource $facadeSource = new FacadeSource(),
        private ExportedServices $exportedServices = new ExportedServices(),
        private ModuleServicesSource $moduleServicesSource = new ModuleServicesSource(),
        private SharedHandlerSources $sharedHandlerSources = new SharedHandlerSources(),
    ) {
    }

    /**
     * @param list<WiredModule> $wiredModules The modules in build order, wired.
     *
     * @throws InvalidArgumentException When a module's classes would not fit the gates.
     *
     * @return array<string, string> The source of each generated file, by file name in `generated/`.
     */
    public function files(array $wiredModules): array
    {
        $exportedWiring = $this->exportedServices->wiring($wiredModules);
        $sharedChunks = $this->sharedChunks($exportedWiring->wiredModules);
        $files = [...$this->servicesFiles($exportedWiring->methods), ...$this->sharedHandlerSources->files($sharedChunks)];
        [$files, $members, $rootless] = $this->moduleFiles($exportedWiring->wiredModules, $sharedChunks, $files);

        // A module's shared handler services are its parts' own, never aggregated (#257).
        unset($members[HandlerServicesNames::KIND]);
        $aggregates = $this->aggregateSources->files($members, $rootless, $files);
        $roots = array_map(static fn (string $file): string => substr($file, 0, -4), array_keys($aggregates));

        $rootless = $this->aggregateSources->rootless($members, $rootless);

        return [...$files, ...$aggregates, ...$this->facadeSource->files($roots, $rootless, $aggregates)];
    }

    /**
     * @param list<WiredModule>       $wiredModules The modules, wired, exports placed.
     * @param list<list<WiredObject>> $sharedChunks The handler services several of them build alike (#414).
     * @param array<string, string>   $files        The files so far, by name.
     *
     * @throws InvalidArgumentException When a module's classes would not fit the gates, or two files share a name.
     *
     * @return array{array<string, string>, array<string, list<string>>, list<string>} The files with each module's own,
     *                                                                                 the classes by kind, and those that
     *                                                                                 read no root.
     */
    private function moduleFiles(array $wiredModules, array $sharedChunks, array $files): array
    {
        $members = [];
        $rootless = [];

        foreach ($wiredModules as $wiredModule) {
            $own = [
                ...$this->moduleClassSource->files($wiredModule, $sharedChunks),
                ...$this->moduleDataClasses->files($wiredModule->module),
            ];
            $studly = $wiredModule->module->studlyName();

            foreach ($own as $kind => $source) {
                $members[preg_replace('/Part\\d+$/', '', $kind) ?? $kind][] = $studly . $kind;
                $files = self::added($files, $studly . $kind . '.php', $source);
            }

            foreach ($this->moduleClassSource->rootless($wiredModule, $sharedChunks) as $kind) {
                $rootless[] = $studly . $kind;
            }
        }

        return [$files, $members, $rootless];
    }

    /**
     * @param list<WiredModule> $wiredModules The modules, wired, exports placed.
     *
     * @throws InvalidArgumentException When one controller alone does not fit a class.
     *
     * @return list<list<WiredObject>> The handler services two or more of them build alike, by the
     *                                 `SharedHandlerServices` class that builds them (#414).
     */
    private function sharedChunks(array $wiredModules): array
    {
        $hoisted = [];

        foreach ($wiredModules as $wiredModule) {
            $hoisted[$wiredModule->module->name] = $this->moduleClassSource->hoisted($wiredModule);
        }

        return $this->sharedHandlerSources->chunks($hoisted);
    }

    /**
     * A module's exported services are called by the classes that take them, never aggregated (#392).
     *
     * @param list<ServicesMethod> $methods Every services method, in build order.
     *
     * @throws InvalidArgumentException When a services class would not fit the gates.
     *
     * @return array<string, string> Each services class's source, by file name.
     */
    private function servicesFiles(array $methods): array
    {
        $files = [];

        foreach ($this->moduleServicesSource->files($methods) as $class => $source) {
            $files[$class . '.php'] = $source;
        }

        return $files;
    }

    /**
     * @param array<string, string> $files  The files so far, by name.
     * @param string                $name   One more file's name.
     * @param string                $source Its source.
     *
     * @throws InvalidArgumentException When a file of that name is already written: a module named for a generated
     *                                  class.
     *
     * @return array<string, string> The files with it.
     */
    private static function added(array $files, string $name, string $source): array
    {
        if (array_key_exists($name, $files)) {
            throw new InvalidArgumentException('the build writes ' . $name . ' twice; rename the module that names it.');
        }

        return [...$files, $name => $source];
    }
}
