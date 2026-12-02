<?php

declare(strict_types=1);

namespace Gates\PhpStan;

use AIC\Controller\Contracts\EventSource;
use AIC\Entity\Application\EntityStore;
use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function count;
use function implode;
use function in_array;
use function preg_match;
use function sprintf;
use function str_replace;

/**
 * A Service or Form is a small final class (gate:8, #387): in a module's
 * `src/Service/` or `src/Form/` a class is final and readonly (an
 * `EventSource` holds its cursor, so it may be final alone), its constructor
 * takes at most 8 parameters, and a Form's takes no `EntityStore`: a Form
 * checks input, a Repository persists.
 *
 * @implements Rule<InClassNode>
 */
final readonly class KindShapeRule implements Rule
{
    /**
     * The most constructor parameters a Service or Form takes.
     */
    private const int MOST = 8;

    /**
     * @return class-string<InClassNode> The node this rule inspects.
     */
    #[Override]
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /**
     * @param InClassNode $node  A class.
     * @param Scope       $scope Where it is.
     *
     * @return list<IdentifierRuleError> One error per broken rule of the shape.
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $kind = self::kind($scope->getFile());
        $classReflection = $node->getClassReflection();

        if ($kind === '' || !$classReflection->isClass()) {
            return [];
        }

        $errors = [];

        foreach ($this->broken($classReflection, $kind) as $broken) {
            $errors[] = RuleErrorBuilder::message(sprintf('A %s is a small final class (#387): %s.', $kind, $broken))
                ->identifier('aic.kindShape')
                ->build();
        }

        return $errors;
    }

    /**
     * @param ClassReflection $classReflection The class.
     * @param string          $kind            `Service` or `Form`.
     *
     * @return list<string> What it breaks, in words.
     */
    private function broken(ClassReflection $classReflection, string $kind): array
    {
        $broken = self::modifiers($classReflection);
        $parameters = self::parameters($classReflection);

        if (count($parameters) > self::MOST) {
            $broken[] = sprintf('its constructor takes %d parameters, more than %d', count($parameters), self::MOST);
        }

        if ($kind === 'Form' && in_array(EntityStore::class, $parameters, true)) {
            $broken[] = 'its constructor takes an EntityStore; persist through a Repository the controller calls';
        }

        return $broken;
    }

    /**
     * @param ClassReflection $classReflection The class.
     *
     * @return list<string> Whether it misses `final` or `readonly`, in words.
     */
    private static function modifiers(ClassReflection $classReflection): array
    {
        $broken = [];

        if (!$classReflection->isFinal()) {
            $broken[] = $classReflection->getName() . ' is not final';
        }

        if (!$classReflection->isReadOnly() && !$classReflection->implementsInterface(EventSource::class)) {
            $broken[] = $classReflection->getName() . ' is not readonly';
        }

        return $broken;
    }

    /**
     * @param ClassReflection $classReflection The class.
     *
     * @return list<string> Each constructor parameter's type as a class name; empty for one that names none.
     */
    private static function parameters(ClassReflection $classReflection): array
    {
        if (!$classReflection->hasConstructor()) {
            return [];
        }

        $names = [];

        foreach ($classReflection->getConstructor()->getVariants() as $extendedParametersAcceptor) {
            foreach ($extendedParametersAcceptor->getParameters() as $extendedParameterReflection) {
                $names[] = implode('|', $extendedParameterReflection->getType()->getObjectClassNames());
            }

            return $names;
        }

        return $names;
    }

    /**
     * @param string $file A file's path.
     *
     * @return string `Service` or `Form` for a file in a module's folder of that kind; empty otherwise.
     */
    private static function kind(string $file): string
    {
        if (preg_match('#/modules/[^/]+/src/Service/#', str_replace('\\', '/', $file)) === 1) {
            return 'Service';
        }

        return preg_match('#/modules/[^/]+/src/Form/#', str_replace('\\', '/', $file)) === 1
            ? 'Form'
            : '';
    }
}
