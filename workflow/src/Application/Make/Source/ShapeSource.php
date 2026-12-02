<?php

declare(strict_types=1);

namespace AIC\Workflow\Application\Make\Source;

use AIC\Workflow\Application\Make\MakeNames;
use AIC\Workflow\Application\Make\MakeTemplates;
use AIC\Workflow\Domain\Make\MadeShape;
use AIC\Workflow\Exception\WorkflowRefusal;

use function implode;
use function str_replace;
use function strtolower;
use function ucfirst;
use function ucwords;

/**
 * The files of the three shape makes (#319): `make:enum`'s enum, with a case
 * for each word, pure or backed by the word or by its place; `make:exception`'s
 * final exception over an SPL one; `make:interface`'s empty interface.
 */
final readonly class ShapeSource
{
    /**
     * @param MakeTemplates $makeTemplates The built-in templates (#301).
     * @param DocParams     $docParams     Pads a value's `@param` lines (#389).
     * @param MakeNames     $makeNames     Turns a field's name into words.
     */
    public function __construct(
        private MakeTemplates $makeTemplates = new MakeTemplates(),
        private DocParams $docParams = new DocParams(),
        private MakeNames $makeNames = new MakeNames(),
    ) {
    }

    /**
     * @param string       $namespace The module's namespace.
     * @param string       $name      The enum.
     * @param string       $words     Its name as words, for the docblock.
     * @param list<string> $cases     Its case words, such as `on_hold`, in order.
     * @param string       $backing   `string`, `int`, or empty for a pure enum.
     *
     * @throws WorkflowRefusal When the template is missing.
     *
     * @return string The enum's bytes.
     */
    public function enum(string $namespace, string $name, string $words, array $cases, string $backing): string
    {
        $lines = [];

        foreach ($cases as $index => $case) {
            $lines[] = '    case ' . str_replace('_', '', ucwords($case, '_')) . $this->value($backing, $case, $index) . ';';
        }

        return $this->makeTemplates->render('enum', 'enum.php.tpl', [
            'backing' => $backing === '' ? '' : ': ' . $backing,
            'cases' => implode("\n\n", $lines),
            'name' => $name,
            'namespace' => $namespace,
            'words' => $words,
        ]);
    }

    /**
     * @param string $namespace The module's namespace.
     * @param string $name      The exception, ending in `Exception`.
     * @param string $words     Its name as words, for the docblock.
     * @param string $parent    The SPL exception it extends.
     *
     * @throws WorkflowRefusal When the template is missing.
     *
     * @return string The exception's bytes.
     */
    public function exception(string $namespace, string $name, string $words, string $parent): string
    {
        return $this->makeTemplates->render('exception', 'exception.php.tpl', [
            'name' => $name,
            'namespace' => $namespace,
            'parent' => $parent,
            'words' => $words,
        ]);
    }

    /**
     * @param string $namespace The module's namespace.
     * @param string $name      The interface.
     * @param string $words     Its name as words, for the docblock.
     *
     * @throws WorkflowRefusal When the template is missing.
     *
     * @return string The interface's bytes.
     */
    public function contract(string $namespace, string $name, string $words): string
    {
        return $this->makeTemplates->render('interface', 'interface.php.tpl', [
            'name' => $name,
            'namespace' => $namespace,
            'words' => $words,
        ]);
    }

    /**
     * @param MadeShape $madeShape A Service, Form or Repository.
     * @param string    $namespace The module's namespace, without the last `\`.
     * @param string    $name      The class's name.
     * @param string    $words     What it is, in words.
     *
     * @throws WorkflowRefusal When the template is missing or a placeholder unfilled.
     *
     * @return string Its source: an empty final readonly class of its kind.
     */
    public function plain(MadeShape $madeShape, string $namespace, string $name, string $words): string
    {
        $kind = strtolower($madeShape->name);

        return $this->makeTemplates->render($kind, $kind . '.php.tpl', ['name' => $name, 'namespace' => $namespace, 'words' => $words]);
    }

    /**
     * @param string                                $namespace The module's namespace, without the last `\`.
     * @param string                                $name      The value's name.
     * @param string                                $words     What it is, in words.
     * @param non-empty-list<array{string, string}> $fields    Each field's name and type.
     *
     * @throws WorkflowRefusal When the template is missing or a placeholder unfilled.
     *
     * @return string Its source: a final readonly value of promoted public properties.
     */
    public function valueClass(string $namespace, string $name, string $words, array $fields): string
    {
        $rows = [];
        $properties = [];

        foreach ($fields as [$field, $type]) {
            $rows[] = [$type, '$' . $field, 'Its ' . strtolower($this->makeNames->words(ucfirst($field))) . '.'];
            $properties[] = '        public ' . $type . ' $' . $field . ',';
        }

        return $this->makeTemplates->render('value', 'value.php.tpl', [
            'name' => $name,
            'namespace' => $namespace,
            'params' => $this->docParams->lines($rows),
            'properties' => implode("\n", $properties),
            'words' => $words,
        ]);
    }

    /**
     * @param string $backing `string`, `int`, or empty.
     * @param string $case    The case's word.
     * @param int    $index   Its place, from 0.
     *
     * @return string Its ` = <value>`, empty for a pure enum.
     */
    private function value(string $backing, string $case, int $index): string
    {
        return match ($backing) {
            'string' => " = '" . $case . "'",
            'int' => ' = ' . ($index + 1),
            default => '',
        };
    }
}
