<?php

declare(strict_types=1);

namespace Gates\PhpStan;

use AIC\Notification\Contracts\Notification;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use Throwable;

use function in_array;
use function preg_match;
use function sprintf;
use function str_contains;
use function str_replace;
use function str_starts_with;

/**
 * What a plain kind makes (gate:8, #388). A module's Repository makes only
 * entity classes, `AIC\Entity` values and exceptions (`aic.repositoryShape`);
 * a module's entity class or a theme's component value class makes no module
 * Service, Repository or Form and no `AIC\*\Application` class
 * (`aic.entityShape`); and a module builds a `Notification` only in its
 * `src/Service/` (`aic.notificationPlace`).
 *
 * @implements Rule<New_>
 */
final readonly class KindNewRule implements Rule
{
    /**
     * The module kinds a value may not make.
     */
    private const string WORKERS = '#^App\\\\[^\\\\]+\\\\(Service|Repository|Form)\\\\#';

    /**
     * The framework layer a value may not make.
     */
    private const string APPLICATION = '#^AIC\\\\[^\\\\]+\\\\Application\\\\#';

    /**
     * @param ReflectionProvider $reflectionProvider Tells an exception from another class.
     */
    public function __construct(
        private ReflectionProvider $reflectionProvider,
    ) {
    }

    /**
     * @return class-string<New_> The node this rule inspects.
     */
    #[Override]
    public function getNodeType(): string
    {
        return New_::class;
    }

    /**
     * @param New_  $node  A `new`.
     * @param Scope $scope Where it is.
     *
     * @return list<IdentifierRuleError> The error for a class its place may not make; none otherwise.
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->class instanceof Name) {
            return [];
        }

        $class = $scope->resolveName($node->class);
        $path = str_replace('\\', '/', $scope->getFile());
        [$identifier, $message] = $this->refusal($class, $path, $scope);

        return $identifier === ''
            ? []
            : [RuleErrorBuilder::message($message)->identifier($identifier)->build()];
    }

    /**
     * @param string $class What is made.
     * @param string $path  Where, as a path.
     * @param Scope  $scope Where, as a scope.
     *
     * @return array{string, string} The identifier and message that refuse it; two empty strings when it may.
     */
    private function refusal(string $class, string $path, Scope $scope): array
    {
        $refusal = preg_match('#/modules/[^/]+/src/Repository/#', $path) === 1
            ? $this->repositoryRefusal($class, $scope)
            : self::valueRefusal($class, $path);

        return $refusal[0] === ''
            ? self::notificationRefusal($class, $path)
            : $refusal;
    }

    /**
     * @param string $class What a Repository makes.
     * @param Scope  $scope Where.
     *
     * @return array{string, string} The refusal when it may not: an entity class, an `AIC\Entity` value, an
     *                               exception or what an interface it implements answers; empty strings otherwise.
     */
    private function repositoryRefusal(string $class, Scope $scope): array
    {
        $makes = preg_match('#^App\\\\[^\\\\]+\\\\Entity\\\\#', $class) === 1 || str_starts_with($class, 'AIC\\Entity\\')
            || in_array($class, self::interfaceAnswers($scope), true);

        if (
            $makes
            || (
                $this->reflectionProvider->hasClass($class)
                && $this->reflectionProvider->getClass($class)->implementsInterface(Throwable::class)
            )
        ) {
            return ['', ''];
        }

        return ['aic.repositoryShape', sprintf('A Repository makes only entity values and exceptions (#388): new %s.', $class)];
    }

    /**
     * @param string $class What is made.
     * @param string $path  Where, as a path.
     *
     * @return array{string, string} The refusal of a module worker or framework service made in a value's place;
     *                               empty strings otherwise.
     */
    private static function valueRefusal(string $class, string $path): array
    {
        $worker = preg_match(self::WORKERS, $class) === 1 || preg_match(self::APPLICATION, $class) === 1;

        return $worker && self::valuePlace($path)
            ? ['aic.entityShape', sprintf('A value makes no Service, Repository, Form or framework service (#388): new %s.', $class)]
            : ['', ''];
    }

    /**
     * @param string $class What is made.
     * @param string $path  Where, as a path.
     *
     * @return array{string, string} The refusal of a Notification a module builds outside its Services; empty
     *                               strings otherwise.
     */
    private static function notificationRefusal(string $class, string $path): array
    {
        $outside = str_contains($path, '/modules/') && preg_match('#/modules/[^/]+/src/Service/#', $path) !== 1;

        return $class === Notification::class && $outside
            ? ['aic.notificationPlace', 'A module builds a Notification only in its src/Service/ (#388).']
            : ['', ''];
    }

    /**
     * @param Scope $scope Where a `new` is.
     *
     * @return list<string> The classes the methods of every interface its class implements answer, which the class
     *                      makes to keep that interface's word (a `UserProvider`'s credentials).
     */
    private static function interfaceAnswers(Scope $scope): array
    {
        $classReflection = $scope->getClassReflection();

        if ($classReflection === null) {
            return [];
        }

        $classes = [];

        foreach ($classReflection->getInterfaces() as $interfaceReflection) {
            $classes = [...$classes, ...self::answersOf($interfaceReflection)];
        }

        return $classes;
    }

    /**
     * @param ClassReflection $classReflection An interface.
     *
     * @return list<string> The classes its methods answer.
     */
    private static function answersOf(ClassReflection $classReflection): array
    {
        $classes = [];

        foreach ($classReflection->getNativeReflection()->getMethods() as $reflectionMethod) {
            foreach ($classReflection->getNativeMethod($reflectionMethod->getName())->getVariants() as $extendedParametersAcceptor) {
                $classes = [...$classes, ...$extendedParametersAcceptor->getReturnType()->getReferencedClasses()];
            }
        }

        return $classes;
    }

    /**
     * @param string $path A file's path.
     *
     * @return bool Whether it holds a module's entity classes or a theme's component classes.
     */
    private static function valuePlace(string $path): bool
    {
        return preg_match('#/modules/[^/]+/src/Entity/#', $path) === 1 || preg_match('#/themes/[^/]+/src/Components/#', $path) === 1;
    }
}
