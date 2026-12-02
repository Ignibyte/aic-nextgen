<?php

declare(strict_types=1);

namespace Gates\PhpStan;

use AIC\Component\Contracts\Component;
use Override;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Reflection\ReflectionProvider;

use function preg_match;
use function sprintf;

/**
 * A theme component is data (#388, `aic.componentShape`), locked as it is: a
 * theme class that implements `Component`, or any class under a theme's
 * `src/Layouts/`, is final and readonly with a constructor and nothing else,
 * every parameter promoted and public, of a scalar, array, enum, theme or
 * `AIC\Component` type, and no constructor body. Whoever builds it computes
 * its values.
 */
final readonly class ComponentShape implements KindShape
{
    /**
     * The namespaces a component's parameter classes come from, enums aside.
     */
    private const array TAKES = ['App\\Theme\\', 'AIC\\Component\\'];

    /**
     * @param ReflectionProvider $reflectionProvider Tells an enum from another class.
     * @param KindTypes          $kindTypes          Reads the classes its members name.
     * @param KindValues         $kindValues         Reads a value's construction.
     */
    public function __construct(
        private ReflectionProvider $reflectionProvider,
        private KindTypes $kindTypes,
        private KindValues $kindValues,
    ) {
    }

    /**
     * @param KindSubject $kindSubject The class.
     *
     * @return bool Whether it is a theme's component or layout class.
     */
    #[Override]
    public function held(KindSubject $kindSubject): bool
    {
        $path = $kindSubject->path;

        if (preg_match('#/themes/[^/]+/src/Layouts/#', $path) === 1) {
            return true;
        }

        return preg_match('#/themes/[^/]+/src/#', $path) === 1 && $kindSubject->classReflection->implementsInterface(Component::class);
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
        $kindTypes = $this->kindTypes;
        $reflectionProvider = $this->reflectionProvider;
        $takes = $kindTypes->refusedTakes(
            $classReflection,
            static fn (string $taken): bool => $kindTypes->startsWithAny($taken, self::TAKES)
                || ($reflectionProvider->hasClass($taken) && $reflectionProvider->getClass($taken)->isEnum()),
            'its constructor takes %s; a component takes scalars, arrays, enums, theme and AIC\\Component types',
        );

        return [...$kindTypes->modifiers($classReflection), ...$this->members($kindSubject->class), ...$takes];
    }

    /**
     * @return string The errors' message.
     */
    #[Override]
    public function lead(): string
    {
        return 'A theme component is data (#388): %s.';
    }

    /**
     * @return string The errors' identifier.
     */
    #[Override]
    public function identifier(): string
    {
        return 'aic.componentShape';
    }

    /**
     * @param Class_ $class The class.
     *
     * @return list<string> Each member beyond a bodiless constructor of public promoted parameters, in words.
     */
    private function members(Class_ $class): array
    {
        $broken = [];

        foreach ($class->getMethods() as $classMethod) {
            $broken = [...$broken, ...$this->method($classMethod)];
        }

        foreach ($class->getProperties() as $property) {
            foreach ($property->props as $propertyItem) {
                $broken[] = sprintf('$%s is declared outside the constructor', $propertyItem->name->toString());
            }
        }

        return $broken;
    }

    /**
     * @param ClassMethod $classMethod One of its methods.
     *
     * @return list<string> What the method breaks, in words.
     */
    private function method(ClassMethod $classMethod): array
    {
        if ($classMethod->name->toString() !== '__construct') {
            return [sprintf('%s() is a method; a component has only its constructor', $classMethod->name->toString())];
        }

        $broken = $this->kindValues->promoted($classMethod->params);

        foreach ($classMethod->params as $param) {
            if ($param->flags !== 0) {
                continue;
            }

            $broken[] = 'a constructor parameter is not promoted; a component keeps each value it takes';
        }

        return ($classMethod->stmts ?? []) === []
            ? $broken
            : [...$broken, 'its constructor has a body; whoever builds a component computes its values'];
    }
}
