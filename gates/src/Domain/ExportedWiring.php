<?php

declare(strict_types=1);

namespace Gates\Domain;

/**
 * The wired modules once each exported composite service is built in one
 * place (#392): their graphs, where such a service is a call on its module's
 * generated `<M>Exports`, and the methods those classes hold.
 */
final readonly class ExportedWiring
{
    /**
     * @param list<WiredModule>    $wiredModules The modules in build order, their graphs calling the services classes.
     * @param list<ServicesMethod> $methods      The services classes' methods, by module and part, in build order.
     */
    public function __construct(
        public array $wiredModules,
        public array $methods,
    ) {
    }
}
