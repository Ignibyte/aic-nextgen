<?php

declare(strict_types=1);

namespace Gates\Domain;

/**
 * One method of a module's generated `<M>Exports` (#392): it builds one
 * composite service the module exports, from the roots it takes, so every
 * module that takes the service calls it instead of building the graph again.
 */
final readonly class ServicesMethod
{
    /**
     * @param string                $module        The module that exports the service.
     * @param string                $servicesClass The generated class that holds it, fully qualified.
     * @param string                $name          The method's name: the service's short name, first letter lower case.
     * @param array<string, string> $parameters    The roots it takes, each type by parameter name, by name.
     * @param WiredObject           $wiredObject   The graph it builds: an exported service in it is a call on its own
     *                                             module's services, and its roots are root nodes.
     * @param bool                  $helper        Whether it is a private helper of a longer method of its class,
     *                                             which builds one of that method's arguments.
     */
    public function __construct(
        public string $module,
        public string $servicesClass,
        public string $name,
        public array $parameters,
        public WiredObject $wiredObject,
        public bool $helper = false,
    ) {
    }
}
