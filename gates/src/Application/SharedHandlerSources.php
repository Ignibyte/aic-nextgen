<?php

declare(strict_types=1);

namespace Gates\Application;

use Gates\Domain\WiredObject;
use InvalidArgumentException;

use function array_filter;

/**
 * Writes `SharedHandlerServices`, then `SharedHandlerServicesPart2` and on (#414): the services
 * two or more modules' handler parts build alike, each built once, so the modules' own
 * `<M>HandlerServices` do not repeat it and gate:14 finds no clone between them.
 */
final readonly class SharedHandlerSources
{
    /**
     * @param CrossModuleSharing    $crossModuleSharing    Finds the services modules build alike.
     * @param HandlerServicesSource $handlerServicesSource Splits them into classes and writes each.
     * @param HandlerServicesNames  $handlerServicesNames  Names the classes.
     * @param WiringContexts        $wiringContexts        The web side's roots.
     */
    public function __construct(
        private CrossModuleSharing $crossModuleSharing = new CrossModuleSharing(),
        private HandlerServicesSource $handlerServicesSource = new HandlerServicesSource(),
        private HandlerServicesNames $handlerServicesNames = new HandlerServicesNames(),
        private WiringContexts $wiringContexts = new WiringContexts(),
    ) {
    }

    /**
     * @param array<string, list<WiredObject>> $hoisted Each module's hoisted handler services, by module.
     *
     * @return list<list<WiredObject>> The services two or more modules build alike, by the class that builds them;
     *                                 none when no two modules do.
     */
    public function chunks(array $hoisted): array
    {
        $shared = $this->crossModuleSharing->shared($hoisted);

        return $shared === []
            ? []
            : $this->handlerServicesSource->chunks($this->handlerServicesNames->shared(), $shared, $this->wiringContexts->web());
    }

    /**
     * @param list<list<WiredObject>> $chunks The shared services by class, from `chunks()`.
     *
     * @throws InvalidArgumentException When a class would not fit the gates.
     *
     * @return array<string, string> Each class's file by file name.
     */
    public function files(array $chunks): array
    {
        $files = [];
        $shared = $this->handlerServicesNames->shared();

        foreach ($chunks as $index => $chunk) {
            $kind = $this->handlerServicesNames->kind($index);
            $files[$shared->studlyName() . $kind . '.php'] = $chunk === []
                ? ''
                : $this->handlerServicesSource->source($shared, $chunks, $index, $this->wiringContexts->web());
        }

        return array_filter($files, static fn (string $source): bool => $source !== '');
    }
}
