<?php

declare(strict_types=1);

namespace Gates\PhpStan;

use Closure;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;

use function array_any;
use function array_filter;
use function array_values;
use function count;
use function sprintf;
use function str_starts_with;

/**
 * The classes a plain kind's members name (#388): what its constructor takes and what its own public methods answer,
 * array items included, so the kind rules judge a class by the types it declares.
 */
final readonly class KindTypes
{
    /**
     * @param InClassNode $inClassNode A class node.
     *
     * @return Class_|null Its syntax when it is a class (not an interface, trait or enum); null otherwise.
     */
    public function plainClass(InClassNode $inClassNode): ?Class_
    {
        $classLike = $inClassNode->getOriginalNode();

        return $classLike instanceof Class_ && $inClassNode->getClassReflection()->isClass()
            ? $classLike
            : null;
    }

    /**
     * @param list<string> $broken     What a class breaks, in words.
     * @param string       $lead       The message, with `%s` for each broken rule.
     * @param string       $identifier The errors' identifier.
     *
     * @return list<IdentifierRuleError> One error per broken rule.
     */
    public function errors(array $broken, string $lead, string $identifier): array
    {
        $errors = [];

        foreach ($broken as $message) {
            $errors[] = RuleErrorBuilder::message(sprintf($lead, $message))->identifier($identifier)->build();
        }

        return $errors;
    }

    /**
     * @param ClassReflection $classReflection The class.
     *
     * @return int How many parameters its constructor takes.
     */
    public function parameterCount(ClassReflection $classReflection): int
    {
        if (!$classReflection->hasConstructor()) {
            return 0;
        }

        foreach ($classReflection->getConstructor()->getVariants() as $extendedParametersAcceptor) {
            return count($extendedParametersAcceptor->getParameters());
        }

        return 0;
    }

    /**
     * @param ClassReflection $classReflection The class.
     *
     * @return list<string> Whether it misses `final` or `readonly`, in words.
     */
    public function modifiers(ClassReflection $classReflection): array
    {
        return array_values(array_filter([
            $classReflection->isFinal() ? '' : $classReflection->getName() . ' is not final',
            $classReflection->isReadOnly() ? '' : $classReflection->getName() . ' is not readonly',
        ], static fn (string $broken): bool => $broken !== ''));
    }

    /**
     * @param ClassReflection       $classReflection The class.
     * @param Closure(string): bool $mayTake         Whether its kind may take a class.
     * @param string                $format          The words for one refused class, with `%s` for it.
     *
     * @return list<string> Each class its constructor takes that its kind may not, in words.
     */
    public function refusedTakes(ClassReflection $classReflection, Closure $mayTake, string $format): array
    {
        $broken = [];

        foreach ($this->constructorClasses($classReflection) as $class) {
            if ($mayTake($class)) {
                continue;
            }

            $broken[] = sprintf($format, $class);
        }

        return $broken;
    }

    /**
     * @param string       $class    A class name.
     * @param list<string> $prefixes Names or namespace prefixes.
     *
     * @return bool Whether the name starts with one of them.
     */
    public function startsWithAny(string $class, array $prefixes): bool
    {
        return array_any($prefixes, static fn (string $prefix): bool => str_starts_with($class, $prefix));
    }

    /**
     * @param ClassReflection $classReflection The class.
     *
     * @return list<string> Every class its constructor's parameter types name.
     */
    public function constructorClasses(ClassReflection $classReflection): array
    {
        if (!$classReflection->hasConstructor()) {
            return [];
        }

        $classes = [];

        foreach ($classReflection->getConstructor()->getVariants() as $extendedParametersAcceptor) {
            foreach ($extendedParametersAcceptor->getParameters() as $extendedParameterReflection) {
                $classes = [...$classes, ...$extendedParameterReflection->getType()->getReferencedClasses()];
            }

            return $classes;
        }

        return $classes;
    }

    /**
     * @param ClassReflection $classReflection The class.
     * @param Scope           $scope           Where it is.
     *
     * @return list<array{string, string}> Each public method it declares, but those an interface it implements
     *                                     decides, with each class its answer names.
     */
    public function answeredClasses(ClassReflection $classReflection, Scope $scope): array
    {
        $answers = [];

        foreach ($this->ownMethods($classReflection) as $method) {
            foreach ($this->answer($classReflection, $method, $scope)->getReferencedClasses() as $class) {
                $answers[] = [$method, $class];
            }
        }

        return $answers;
    }

    /**
     * @param ClassReflection $classReflection The class.
     *
     * @return list<string> The public methods it declares itself, but its constructor and those an interface it
     *                      implements decides.
     */
    public function ownMethods(ClassReflection $classReflection): array
    {
        $methods = [];

        foreach ($classReflection->getNativeReflection()->getMethods() as $reflectionMethod) {
            $name = $reflectionMethod->getName();
            $own = $reflectionMethod->getDeclaringClass()->getName() === $classReflection->getName();

            if (
                !$own
                || !$reflectionMethod->isPublic()
                || $name === '__construct'
                || self::decided($classReflection, $name)
            ) {
                continue;
            }

            $methods[] = $name;
        }

        return $methods;
    }

    /**
     * @param ClassReflection $classReflection The class.
     * @param string          $method          One of its methods.
     * @param Scope           $scope           Where it is.
     *
     * @return Type What the method answers, its docblock's type included.
     */
    public function answer(ClassReflection $classReflection, string $method, Scope $scope): Type
    {
        foreach ($classReflection->getMethod($method, $scope)->getVariants() as $extendedParametersAcceptor) {
            return $extendedParametersAcceptor->getReturnType();
        }

        return new MixedType();
    }

    /**
     * @param ClassReflection $classReflection The class.
     * @param string          $method          One of its methods.
     *
     * @return bool Whether an interface it implements declares the method, so decides its shape.
     */
    private static function decided(ClassReflection $classReflection, string $method): bool
    {
        return array_any(
            $classReflection->getInterfaces(),
            static fn (ClassReflection $classReflection): bool => $classReflection->hasNativeMethod($method),
        );
    }
}
