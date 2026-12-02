<?php

declare(strict_types=1);

namespace Gates\PhpStan;

use AIC\Component\Contracts\Component;
use Override;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use ReflectionProperty;

use function preg_match;
use function sprintf;
use function str_starts_with;

/**
 * An entity class is a definition or a value (#388, `aic.entityShape`). In a
 * module's `src/Entity/`, and among a theme's component value classes, a class
 * whose public methods answer `AIC\Entity\Domain` classes (an entity type, a
 * state machine) is a definition: every public method answers one and no
 * property is public. Any other class is a value: every property is promoted
 * in the constructor and public, and the constructor's body only guards. Both
 * are final and readonly; what a value makes is held by `KindNewRule`.
 */
final readonly class EntityShape implements KindShape
{
    /**
     * The namespace a definition's answers come from.
     */
    private const string DEFINES = 'AIC\\Entity\\Domain\\';

    /**
     * @param KindTypes  $kindTypes  Reads the classes its members name.
     * @param KindValues $kindValues Reads a value's construction.
     */
    public function __construct(
        private KindTypes $kindTypes,
        private KindValues $kindValues,
    ) {
    }

    /**
     * @param KindSubject $kindSubject The class.
     *
     * @return bool Whether it is a module's entity class or a theme's component value class.
     */
    #[Override]
    public function held(KindSubject $kindSubject): bool
    {
        $path = $kindSubject->path;

        if (preg_match('#/modules/[^/]+/src/Entity/#', $path) === 1) {
            return true;
        }

        return preg_match('#/themes/[^/]+/src/Components/#', $path) === 1
            && !$kindSubject->classReflection->implementsInterface(Component::class);
    }

    /**
     * @param KindSubject $kindSubject The class.
     *
     * @return list<string> What it breaks, in words.
     */
    #[Override]
    public function broken(KindSubject $kindSubject): array
    {
        $classReflection = $kindSubject->classReflection;
        return $this->definition($classReflection, $kindSubject->scope)
            ? $this->definitionBroken($classReflection, $kindSubject->scope)
            : [...$this->kindTypes->modifiers($classReflection), ...$this->kindValues->broken($kindSubject->class)];
    }

    /**
     * @return string The errors' message.
     */
    #[Override]
    public function lead(): string
    {
        return 'An entity class is a definition or a value (#388): %s.';
    }

    /**
     * @return string The errors' identifier.
     */
    #[Override]
    public function identifier(): string
    {
        return 'aic.entityShape';
    }

    /**
     * @param ClassReflection $classReflection The class.
     * @param Scope           $scope           Where it is.
     *
     * @return bool Whether a public method of its own answers an `AIC\Entity\Domain` class.
     */
    private function definition(ClassReflection $classReflection, Scope $scope): bool
    {
        foreach ($this->kindTypes->answeredClasses($classReflection, $scope) as [, $class]) {
            if (str_starts_with($class, self::DEFINES)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param ClassReflection $classReflection The class, a definition.
     * @param Scope           $scope           Where it is.
     *
     * @return list<string> What it breaks, in words.
     */
    private function definitionBroken(ClassReflection $classReflection, Scope $scope): array
    {
        $broken = $this->kindTypes->modifiers($classReflection);

        foreach ($this->kindTypes->ownMethods($classReflection) as $method) {
            if ($this->defines($this->kindTypes->answer($classReflection, $method, $scope)->getReferencedClasses())) {
                continue;
            }

            $broken[] = sprintf(
                "%s() answers no entity definition; a definition's public methods answer EntityType or StateMachine",
                $method,
            );
        }

        foreach ($classReflection->getNativeReflection()->getProperties(ReflectionProperty::IS_PUBLIC) as $reflectionProperty) {
            $broken[] = sprintf('$%s is public; a definition keeps its parts private', $reflectionProperty->getName());
        }

        return $broken;
    }

    /**
     * @param list<string> $classes The classes a method's answer names.
     *
     * @return bool Whether it names at least one class and only `AIC\Entity\Domain` ones.
     */
    private function defines(array $classes): bool
    {
        foreach ($classes as $class) {
            if (!str_starts_with($class, self::DEFINES)) {
                return false;
            }
        }

        return $classes !== [];
    }
}
