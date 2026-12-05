<?php

declare(strict_types=1);

namespace Gates\Application;

use Gates\Domain\ServicesMethod;
use InvalidArgumentException;

use function array_key_exists;
use function array_shift;
use function implode;
use function strtr;

/**
 * Writes a module's generated `<M>Exports` and its parts (#392): one public
 * method per exported composite service, taking the roots its graph reads and
 * answering a new one, then the private helpers a long method needs.
 */
final readonly class ModuleServicesSource
{
    /**
     * One method: `{params}`, `{throws}`, `{type}`, `{for}`, `{visibility}`, `{name}`, `{signature}` (through the
     * opening brace) and `{body}`.
     */
    private const string METHOD = <<<'PHP'
            /**
        {params}{throws}     * @return {type} A new one, {for}.
             */
            {visibility} function {name}{signature}
        {body}
            }
        PHP;

    /**
     * @param PhpClassFile           $phpClassFile           Lays out the file.
     * @param ConstructionExceptions $constructionExceptions Follows the calls' exception contracts.
     * @param ExceptionDocs          $exceptionDocs          Writes the exception documentation.
     * @param ExportsBody            $exportsBody            Writes each method's body.
     * @param ExportsSignature       $exportsSignature       Writes each method's parameters.
     */
    public function __construct(
        private PhpClassFile $phpClassFile = new PhpClassFile(),
        private ConstructionExceptions $constructionExceptions = new ConstructionExceptions(),
        private ExceptionDocs $exceptionDocs = new ExceptionDocs(),
        private ExportsBody $exportsBody = new ExportsBody(),
        private ExportsSignature $exportsSignature = new ExportsSignature(),
    ) {
    }

    /**
     * @param list<ServicesMethod> $methods Every services method, in build order.
     *
     * @throws InvalidArgumentException When a class would not fit the gates.
     *
     * @return array<string, string> Each services class's source, by its short name.
     */
    public function files(array $methods): array
    {
        $byClass = [];

        foreach ($methods as $method) {
            $byClass[$method->servicesClass][] = $method;
        }

        $files = [];

        foreach ($byClass as $class => $classMethods) {
            $files[$this->phpClassFile->short($class)] = $this->source($class, $classMethods);
        }

        return $files;
    }

    /**
     * @param string                         $class   The services class, fully qualified.
     * @param non-empty-list<ServicesMethod> $methods Its methods.
     *
     * @throws InvalidArgumentException When it would not fit the gates.
     *
     * @return string Its file.
     */
    private function source(string $class, array $methods): string
    {
        $module = $methods[0]->module;
        [$classes, $bodies, $written] = [[], [], []];

        // Public methods first, then each private helper a long one needs, once by name.
        while ($methods !== []) {
            $method = array_shift($methods);

            if (array_key_exists($method->name, $written)) {
                continue;
            }

            [$body, $named, $helpers] = $this->method($method);
            [$bodies[], $classes, $written[$method->name]] = [$body, [...$classes, ...$named], true];
            $methods = [...$methods, ...$helpers];
        }

        $declaration = 'final readonly class ' . $this->phpClassFile->short($class) . "\n{\n" . implode("\n\n", $bodies) . "\n}";
        $docblock = $this->phpClassFile->generated(
            'modules/' . $module . '/' . $module . '.module.php',
            'Its exported services, built once.',
        );

        return $this->phpClassFile->file('App\\Generated', $classes, [], $docblock, $declaration);
    }

    /**
     * @param ServicesMethod $servicesMethod A method.
     *
     * @throws InvalidArgumentException When a factory product has no factory receiver, two locals share a name, or
     *                                  the method is too long even with its arguments built by helpers.
     *
     * @return array{string, list<string>, list<ServicesMethod>} Its code, the classes it names, and the helpers it
     *                                                           calls.
     */
    private function method(ServicesMethod $servicesMethod): array
    {
        [$lines, $named, $helpers] = $this->exportsBody->lines($servicesMethod);
        $graph = $servicesMethod->wiredObject;
        $exceptions = $this->constructionExceptions->constructed($graph);
        $visibility = $servicesMethod->helper
            ? 'private'
            : 'public';
        $head = '    ' . $visibility . ' function ' . $servicesMethod->name;
        $type = $this->phpClassFile->short($graph->class);
        $code = strtr(self::METHOD, [
            '{body}' => implode("\n", $lines),
            '{for}' => $servicesMethod->helper ? 'for the method that asked' : 'for every module that takes it',
            '{name}' => $servicesMethod->name,
            '{params}' => $this->exportsSignature->docs($servicesMethod->parameters),
            '{signature}' => $this->exportsSignature->signature($head, $servicesMethod->parameters, $type),
            '{throws}' => $this->exceptionDocs->block($exceptions),
            '{type}' => $type,
            '{visibility}' => $visibility,
        ]);
        $classes = [$graph->class, ...$this->exportsSignature->classes($servicesMethod->parameters), ...$named, ...$exceptions];

        return [$code, $classes, $helpers];
    }
}
