<?php

declare(strict_types=1);

namespace Gates\Application;

use Gates\Domain\ContextClass;
use Gates\Domain\ContextEntry;
use Gates\Domain\WiredModule;
use Gates\Domain\WiredObject;
use InvalidArgumentException;
use Psr\Http\Server\RequestHandlerInterface;

use function array_filter;
use function array_flip;
use function array_intersect_key;
use function array_key_exists;
use function array_keys;
use function array_map;
use function array_merge;
use function array_slice;
use function array_values;
use function count;
use function implode;
use function in_array;

/**
 * A module's handlers in as many generated classes as they need (#126):
 * `<M>Handlers`, then `<M>HandlersPart2` and on, each holding the controllers
 * in manifest order until one more would pass PHPCS's 20-line method or
 * PHPMD's coupling of 15. Each part builds the services its own controllers
 * take; a request reaches one handler, so a service built in two parts is
 * never shared. A module that needs more than one part builds the services
 * two of its controllers take in `<M>HandlerServices` (#257), which each part
 * calls, so no two parts open with the same statements; a controller too large
 * for a part of its own has its composite services built there too (#334).
 * `ModuleHandlers` merges every part.
 */
final readonly class HandlerParts
{
    /**
     * @param ContextClassSource    $contextClassSource    Builds a part, refusing one that does not fit.
     * @param WiringContexts        $wiringContexts        The web side's roots.
     * @param HandlerSharing        $handlerSharing        Finds the services parts share (#257).
     * @param HandlerServicesSource $handlerServicesSource Writes the classes that build them.
     * @param HandlerServicesNames  $handlerServicesNames  Names those classes and the calls to them.
     */
    public function __construct(
        private ContextClassSource $contextClassSource = new ContextClassSource(),
        private WiringContexts $wiringContexts = new WiringContexts(),
        private HandlerSharing $handlerSharing = new HandlerSharing(),
        private HandlerServicesSource $handlerServicesSource = new HandlerServicesSource(),
        private HandlerServicesNames $handlerServicesNames = new HandlerServicesNames(),
    ) {
    }

    /**
     * @param WiredModule             $wiredModule  A module, wired.
     * @param list<ContextEntry>      $entries      Its controllers' entries, in manifest order.
     * @param list<list<WiredObject>> $sharedChunks The services several modules build alike, by the
     *                                              `SharedHandlerServices` class that builds them (#414).
     *
     * @throws InvalidArgumentException When one controller alone does not fit a class.
     *
     * @return array<string, ContextClass> The parts by kind suffix: `Handlers`, `HandlersPart2`, ...
     */
    public function parts(WiredModule $wiredModule, array $entries, array $sharedChunks = []): array
    {
        $chunks = $this->chunks($wiredModule, $entries, $sharedChunks);
        $web = $this->wiringContexts->web();
        $calls = [
            ...$this->handlerServicesNames->calls($wiredModule->module, $chunks, null, $web),
            ...$this->handlerServicesNames->calls($this->handlerServicesNames->shared(), $sharedChunks, null, $web),
        ];
        $chunked = [$chunks, $sharedChunks];
        $parts = [];

        foreach ($this->groups($wiredModule, $entries, $calls, $chunked) as $index => $group) {
            $parts[self::suffix($index)] = $this->part($wiredModule, $index, $group, $calls, $chunked);
        }

        return $parts;
    }

    /**
     * @param WiredModule             $wiredModule  A module, wired.
     * @param list<ContextEntry>      $entries      Its controllers' entries, in manifest order.
     * @param list<list<WiredObject>> $sharedChunks The services several modules build alike (#414).
     *
     * @throws InvalidArgumentException When one controller alone does not fit a class.
     *
     * @return array<string, string> Its `<M>HandlerServices` source by kind suffix, when it needs more than one part
     *                               and two controllers share a service; none otherwise.
     */
    public function services(WiredModule $wiredModule, array $entries, array $sharedChunks = []): array
    {
        $chunks = $this->chunks($wiredModule, $entries, $sharedChunks);
        $sources = [];

        foreach ($chunks as $index => $chunk) {
            $sources[$this->handlerServicesNames->kind($index)] = $chunk === []
                ? ''
                : $this->handlerServicesSource->source($wiredModule->module, $chunks, $index, $this->wiringContexts->web(), $sharedChunks);
        }

        return array_filter($sources, static fn (string $source): bool => $source !== '');
    }

    /**
     * @param WiredModule        $wiredModule A module, wired.
     * @param list<ContextEntry> $entries     Its controllers' entries.
     *
     * @throws InvalidArgumentException When one controller alone does not fit a class.
     *
     * @return list<WiredObject> The services its parts share and the composite services of a controller too large
     *                           for a part, a service after those it takes; none when neither is.
     */
    public function hoisted(WiredModule $wiredModule, array $entries): array
    {
        $controllers = array_map(static fn (ContextEntry $contextEntry): WiredObject => $contextEntry->wiredObject, $entries);
        $shared = count($this->groups($wiredModule, $entries, [], [[], []])) < 2
            ? []
            : $this->handlerSharing->shared($controllers);

        return $this->handlerSharing->withOversized($shared, $this->oversized($wiredModule, $entries));
    }

    /**
     * @param WiredModule             $wiredModule  A module, wired.
     * @param list<ContextEntry>      $entries      Its controllers' entries.
     * @param list<list<WiredObject>> $sharedChunks The services several modules build alike (#414), left out.
     *
     * @throws InvalidArgumentException When one controller alone does not fit a class.
     *
     * @return list<list<WiredObject>> The module's own hoisted services by the `<M>HandlerServices` class that
     *                                 builds them; none when it has none.
     */
    private function chunks(WiredModule $wiredModule, array $entries, array $sharedChunks): array
    {
        $elsewhere = array_map(static fn (WiredObject $wiredObject): string => $wiredObject->class, array_merge([], ...$sharedChunks));
        $shared = array_values(array_filter(
            $this->hoisted($wiredModule, $entries),
            static fn (WiredObject $wiredObject): bool => !in_array($wiredObject->class, $elsewhere, true),
        ));

        return $shared === []
            ? []
            : $this->handlerServicesSource->chunks($wiredModule->module, $shared, $this->wiringContexts->web(), $sharedChunks);
    }

    /**
     * @param WiredModule        $wiredModule A module, wired.
     * @param list<ContextEntry> $entries     Its controllers' entries.
     *
     * @return list<WiredObject> The controllers too large for a part of their own, wired (#334).
     */
    private function oversized(WiredModule $wiredModule, array $entries): array
    {
        $oversized = [];

        foreach ($entries as $entry) {
            $oversized = $this->fits($wiredModule, 0, [$entry], [], [[], []])
                ? $oversized
                : [...$oversized, $entry->wiredObject];
        }

        return $oversized;
    }

    /**
     * @param WiredModule                                             $wiredModule A module, wired.
     * @param list<ContextEntry>                                      $entries     Its controllers' entries, in manifest order.
     * @param array<string, string>                                   $calls       Each shared service's call, by class.
     * @param array{list<list<WiredObject>>, list<list<WiredObject>>} $chunked     The module's shared services and
     *                                                                             those several modules share, by the
     *                                                                             class that builds them.
     *
     * @return list<list<ContextEntry>> The entries in parts, in order, each part as large as fits.
     */
    private function groups(WiredModule $wiredModule, array $entries, array $calls, array $chunked): array
    {
        $groups = [[]];

        foreach ($entries as $entry) {
            $last = count($groups) - 1;
            $grown = [...$groups[$last], $entry];
            $fits = $groups[$last] === [] || $this->fits($wiredModule, $last, $grown, $calls, $chunked);
            $groups = $fits
                ? [...array_slice($groups, 0, $last), $grown]
                : [...$groups, [$entry]];
        }

        return $groups;
    }

    /**
     * @param WiredModule                                             $wiredModule A module, wired.
     * @param int                                                     $index       The part's place, from 0.
     * @param list<ContextEntry>                                      $entries     Its entries.
     * @param array<string, string>                                   $calls       Each shared service's call, by class.
     * @param array{list<list<WiredObject>>, list<list<WiredObject>>} $chunked     The module's shared services and
     *                                                                             those several modules share, by the
     *                                                                             class that builds them.
     *
     * @return bool Whether the part builds within the gates' limits.
     */
    private function fits(WiredModule $wiredModule, int $index, array $entries, array $calls, array $chunked): bool
    {
        try {
            $this->contextClassSource->source($wiredModule->module, $this->part($wiredModule, $index, $entries, $calls, $chunked));
        } catch (InvalidArgumentException) {
            return false;
        }

        return true;
    }

    /**
     * @param WiredModule                                             $wiredModule A module, wired.
     * @param int                                                     $index       The part's place, from 0.
     * @param list<ContextEntry>                                      $entries     Its entries.
     * @param array<string, string>                                   $calls       Each shared service's call, by class.
     * @param array{list<list<WiredObject>>, list<list<WiredObject>>} $chunked     The module's shared services and
     *                                                                             those several modules share, by the
     *                                                                             class that builds them.
     *
     * @return ContextClass The part, taking from `<M>HandlerServices` the shared services its controllers take.
     */
    private function part(
        WiredModule $wiredModule,
        int $index,
        array $entries,
        array $calls,
        array $chunked,
    ): ContextClass {
        $seeds = self::seeds($entries, $calls);
        $web = $this->wiringContexts->web();
        $names = $this->handlerServicesNames;
        [$prelude, $rooted, $classes] = $names->prelude($wiredModule->module, $chunked[0], array_keys($seeds), $web);
        [$sharedPrelude, $sharedRooted, $sharedClasses] = $names->prelude($names->shared(), $chunked[1], array_keys($seeds), $web);

        return new ContextClass(
            $wiredModule->module->studlyName() . self::suffix($index),
            $web,
            'byId',
            'array<string, RequestHandlerInterface>',
            "The module's handlers by id.",
            [RequestHandlerInterface::class, ...$sharedClasses, ...$classes],
            $entries,
            $seeds,
            implode("\n", array_filter([$sharedPrelude, $prelude], static fn (string $lines): bool => $lines !== '')),
            $rooted || $sharedRooted,
        );
    }

    /**
     * @param list<ContextEntry>    $entries A part's entries.
     * @param array<string, string> $calls   Each shared service's call, by class.
     *
     * @return array<string, string> The calls of the shared services those entries take, by class: the outermost on
     *                               each path, since a shared service's own are built inside its class (#261).
     */
    private static function seeds(array $entries, array $calls): array
    {
        $taken = [];

        foreach ($entries as $entry) {
            $taken = [...$taken, ...self::outermost($entry->wiredObject, $calls)];
        }

        return array_intersect_key($calls, array_flip($taken));
    }

    /**
     * @param WiredObject           $wiredObject An object a part builds.
     * @param array<string, string> $calls       Each shared service's call, by class.
     *
     * @return list<string> The shared services it is built from, by class, the first met on each path: a part calls
     *                      those, and never reaches what they are built from.
     */
    private static function outermost(WiredObject $wiredObject, array $calls): array
    {
        $taken = [];

        foreach ($wiredObject->arguments as $argument) {
            if ($argument->root !== '') {
                continue;
            }

            $taken = array_key_exists($argument->class, $calls)
                ? [...$taken, $argument->class]
                : [...$taken, ...self::outermost($argument, $calls)];
        }

        return $taken;
    }

    /**
     * @param int $index A part's place, from 0.
     *
     * @return string Its kind suffix: `Handlers`, `HandlersPart2`, ...
     */
    private static function suffix(int $index): string
    {
        return $index === 0
            ? 'Handlers'
            : 'HandlersPart' . ($index + 1);
    }
}
