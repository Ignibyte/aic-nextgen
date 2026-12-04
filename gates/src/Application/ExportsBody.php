<?php

declare(strict_types=1);

namespace Gates\Application;

use Gates\Domain\ServicesMethod;
use Gates\Domain\WiredObject;
use InvalidArgumentException;

use function array_filter;
use function array_key_exists;
use function array_keys;
use function array_map;
use function array_values;
use function implode;
use function lcfirst;
use function sprintf;
use function substr_count;

/**
 * Writes the body of a generated `<M>Exports` method (#392), its roots held
 * as parameters and its services placed as the context classes place theirs.
 * A body over PHPCS's 20 lines has each composite argument of its service
 * built by a private helper of the same class instead.
 */
final readonly class ExportsBody
{
    /**
     * The most lines a method's body may take (PHPCS's 20-line function limit).
     */
    private const int MAX_LINES = 20;

    /**
     * @param PhpClassFile   $phpClassFile   Shortens class names.
     * @param CallSource     $callSource     Writes the code that builds each object.
     * @param WiringContexts $wiringContexts A side's roots, which no method reads.
     * @param ExportedGraphs $exportedGraphs Reads the graphs.
     */
    public function __construct(
        private PhpClassFile $phpClassFile = new PhpClassFile(),
        private CallSource $callSource = new CallSource(),
        private WiringContexts $wiringContexts = new WiringContexts(),
        private ExportedGraphs $exportedGraphs = new ExportedGraphs(),
    ) {
    }

    /**
     * @param ServicesMethod $servicesMethod A method.
     *
     * @throws InvalidArgumentException When a factory product has no factory receiver, two locals share a name, or
     *                                  the body is too long even with its arguments built by helpers.
     *
     * @return array{list<string>, list<string>, list<ServicesMethod>} Its body's lines, the classes they name, and
     *                                                                 the helpers it calls.
     */
    public function lines(ServicesMethod $servicesMethod): array
    {
        [$lines, $named] = $this->body($servicesMethod);

        if (self::lineCount($lines) <= self::MAX_LINES) {
            return [$lines, $named, []];
        }

        [$helped, $helpers] = $this->helped($servicesMethod);
        [$lines, $named] = $this->body($helped);

        if (self::lineCount($lines) > self::MAX_LINES) {
            throw new InvalidArgumentException(sprintf(
                "the generated %s::%s() would be %d lines, over PHPCS's %d.",
                $this->phpClassFile->short($servicesMethod->servicesClass),
                $servicesMethod->name,
                self::lineCount($lines),
                self::MAX_LINES,
            ));
        }

        return [$lines, $named, $helpers];
    }

    /**
     * @param ServicesMethod $servicesMethod A method.
     *
     * @throws InvalidArgumentException When a factory product has no factory receiver, or two locals share a name.
     *
     * @return array{list<string>, list<string>} Its body's lines, and the classes they name.
     */
    private function body(ServicesMethod $servicesMethod): array
    {
        $locals = [$servicesMethod->servicesClass => '$this'];

        foreach (array_keys($servicesMethod->parameters) as $name) {
            $locals['$' . $name] = '$' . $name;
        }

        $wiredObject = $this->parameterized($servicesMethod->wiredObject);
        [$locals, $lines, $named] = $this->placed($wiredObject, [$locals, [], []], $this->uses($wiredObject), $servicesMethod->module);
        $return = $this->callSource->fitted('        return ', $wiredObject, $locals, $this->wiringContexts->console(), ';');
        $lines = [...$lines, ...($lines === [] ? [] : ['']), $return];
        $own = static fn (string $class): bool => $class !== $servicesMethod->servicesClass;

        return [$lines, array_values(array_filter($named, $own))];
    }

    /**
     * @param ServicesMethod $servicesMethod A method too long to write.
     *
     * @return array{ServicesMethod, list<ServicesMethod>} It, each composite argument of its service a call on a
     *                                                     helper, and the helpers.
     */
    private function helped(ServicesMethod $servicesMethod): array
    {
        $graph = $servicesMethod->wiredObject;
        $arguments = [];
        $helpers = [];

        foreach ($graph->arguments as $argument) {
            [$arguments[], $helper] = $this->exportedGraphs->composite($argument)
                ? $this->helper($servicesMethod, $argument)
                : [$argument, []];
            $helpers = [...$helpers, ...$helper];
        }

        $wiredObject = new WiredObject($graph->class, $graph->root, $arguments, $graph->method, $graph->built);
        $helped = new ServicesMethod(
            $servicesMethod->module,
            $servicesMethod->servicesClass,
            $servicesMethod->name,
            $servicesMethod->parameters,
            $wiredObject,
            $servicesMethod->helper,
        );

        return [$helped, $helpers];
    }

    /**
     * @param ServicesMethod $servicesMethod The method too long to write.
     * @param WiredObject    $wiredObject    A composite argument of its service.
     *
     * @return array{WiredObject, list<ServicesMethod>} The argument as a call on its helper, and the helper.
     */
    private function helper(ServicesMethod $servicesMethod, WiredObject $wiredObject): array
    {
        $name = lcfirst($this->phpClassFile->short($wiredObject->class));
        $roots = $this->exportedGraphs->roots($wiredObject) ?? [];
        $parameters = array_map(static fn (WiredObject $wiredObject): string => $wiredObject->class, $roots);
        $receiver = new WiredObject($servicesMethod->servicesClass, '', []);
        $call = new WiredObject($wiredObject->class, '', [$receiver, ...array_values($roots)], $name, $wiredObject);
        $helper = new ServicesMethod($servicesMethod->module, $servicesMethod->servicesClass, $name, $parameters, $wiredObject, true);

        return [$call, [$helper]];
    }

    /**
     * @param WiredObject $wiredObject A node of the method's graph.
     *
     * @return WiredObject It, each root a node keyed by its parameter, which the method holds as a local.
     */
    private function parameterized(WiredObject $wiredObject): WiredObject
    {
        if ($wiredObject->root !== '') {
            return new WiredObject('$' . $this->exportedGraphs->parameter($wiredObject), '', []);
        }

        return new WiredObject(
            $wiredObject->class,
            '',
            array_map($this->parameterized(...), $wiredObject->arguments),
            $wiredObject->method,
            $wiredObject->built,
        );
    }

    /**
     * @param WiredObject $wiredObject The method's graph.
     *
     * @return array<string, int> How many times each class is built in it.
     */
    private function uses(WiredObject $wiredObject): array
    {
        $uses = [];

        foreach ($wiredObject->services() as $service) {
            $uses[$service] = ($uses[$service] ?? 0) + 1;
        }

        return $uses;
    }

    /**
     * Place what a node is built from, dependencies first: a local for one used twice or too long, else in place.
     *
     * @param WiredObject                                              $wiredObject A node whose arguments to place.
     * @param array{array<string, string>, list<string>, list<string>} $state       The locals by class, the
     *                                                                              statements, the classes named.
     * @param array<string, int>                                       $uses        How many times each is built.
     * @param string                                                   $module      The module, for a refusal.
     *
     * @throws InvalidArgumentException When a factory product has no factory receiver, or two locals share a name.
     *
     * @return array{array<string, string>, list<string>, list<string>} The state, its arguments placed.
     */
    private function placed(WiredObject $wiredObject, array $state, array $uses, string $module): array
    {
        $wiringRoots = $this->wiringContexts->console();

        foreach ($wiredObject->arguments as $argument) {
            $state = array_key_exists($argument->class, $state[0])
                ? $state
                : $this->callSource->placement(
                    $argument,
                    $this->placed($argument, $state, $uses, $module),
                    $uses[$argument->class] ?? 0,
                    $wiringRoots,
                    $module,
                );
        }

        return $state;
    }

    /**
     * @param list<string> $lines A method body's statements, a statement over several lines included.
     *
     * @return int How many lines they take.
     */
    private static function lineCount(array $lines): int
    {
        return substr_count(implode("\n", $lines), "\n") + 1;
    }
}
