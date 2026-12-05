<?php

declare(strict_types=1);

namespace Gates\Application;

use Gates\Domain\WiredObject;

use function array_count_values;
use function array_filter;
use function array_key_exists;
use function array_map;
use function array_values;
use function serialize;

/**
 * Finds the handler services two or more modules build alike (#414): a service each of their
 * `<M>HandlerServices` would hoist, wired the same way in each, down to its roots. Those are
 * built once, in `SharedHandlerServices`, which each module's handler parts call directly, so
 * no two modules' generated classes repeat a method.
 */
final readonly class CrossModuleSharing
{
    /**
     * @param PhpClassFile $phpClassFile Short names, for the methods the services take.
     */
    public function __construct(
        private PhpClassFile $phpClassFile = new PhpClassFile(),
    ) {
    }

    /**
     * @param array<string, list<WiredObject>> $hoisted Each module's hoisted services by module, a service after
     *                                                  those it takes.
     *
     * @return list<WiredObject> The services two or more modules hoist alike, a service after those it takes; a
     *                           class wired differently in two modules, or whose short name another one takes,
     *                           stays with its modules.
     */
    public function shared(array $hoisted): array
    {
        $first = [];
        $counts = [];
        $differs = [];

        foreach ($hoisted as $services) {
            foreach ($services as $service) {
                $class = $service->class;
                $first[$class] ??= $service;
                $counts[$class] = ($counts[$class] ?? 0) + 1;
                $differs[$class] = ($differs[$class] ?? false) || serialize($first[$class]) !== serialize($service);
            }
        }

        $shared = array_filter(
            $first,
            static fn (WiredObject $wiredObject): bool => $counts[$wiredObject->class] > 1 && !$differs[$wiredObject->class],
        );

        return $this->namedOnce(array_values($shared));
    }

    /**
     * @param list<WiredObject> $services Services in build order.
     *
     * @return list<WiredObject> Those whose short name no other one of them takes.
     */
    private function namedOnce(array $services): array
    {
        $shorts = array_count_values(array_map(
            fn (WiredObject $wiredObject): string => $this->phpClassFile->short($wiredObject->class),
            $services,
        ));

        return array_values(array_filter(
            $services,
            fn (WiredObject $wiredObject): bool => array_key_exists($this->phpClassFile->short($wiredObject->class), $shorts)
                && $shorts[$this->phpClassFile->short($wiredObject->class)] === 1,
        ));
    }
}
