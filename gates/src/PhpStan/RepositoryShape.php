<?php

declare(strict_types=1);

namespace Gates\PhpStan;

use AIC\Component\Application\DetailRows;
use AIC\Component\Application\ListRows;
use AIC\Database\Contracts\Row;
use Override;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;

use function preg_match;
use function sprintf;

/**
 * A Repository reads and writes entities (#388, `aic.repositoryShape`): in a
 * module's `src/Repository/` a class is final and readonly; its constructor
 * takes only the entity store and the rest of `AIC\Entity`, the clock, the
 * framework's row readers, entity classes and other repositories; and a public
 * method answers a scalar, an array, nothing, a `Row` or an entity class,
 * unless an interface the class implements decides its answer.
 */
final readonly class RepositoryShape implements KindShape
{
    /**
     * The framework classes a constructor may take, by name or namespace prefix.
     */
    private const array TAKES = ['AIC\\Entity\\', 'AIC\\Clock\\', 'Psr\\Clock\\', ListRows::class, DetailRows::class];

    /**
     * The module classes a constructor may take: entity classes and repositories.
     */
    private const string MODULE_TAKES = '#^App\\\\[^\\\\]+\\\\(Entity|Repository)\\\\#';

    /**
     * The module classes a public method may answer: entity classes.
     */
    private const string MODULE_ANSWERS = '#^App\\\\[^\\\\]+\\\\Entity\\\\#';

    /**
     * @param KindTypes $kindTypes Reads the classes its members name.
     */
    public function __construct(
        private KindTypes $kindTypes,
    ) {
    }

    /**
     * @param KindSubject $kindSubject The class.
     *
     * @return bool Whether it sits in a module's `src/Repository/`.
     */
    #[Override]
    public function held(KindSubject $kindSubject): bool
    {
        return preg_match('#/modules/[^/]+/src/Repository/#', $kindSubject->path) === 1;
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
        $takes = $kindTypes->refusedTakes(
            $classReflection,
            static fn (string $taken): bool => $kindTypes->startsWithAny($taken, self::TAKES)
                || preg_match(self::MODULE_TAKES, $taken) === 1,
            'its constructor takes %s; a Repository takes the entity store, entity types, repositories, the clock and the row readers',
        );

        return [...$kindTypes->modifiers($classReflection), ...$takes, ...$this->answers($classReflection, $kindSubject->scope)];
    }

    /**
     * @return string The errors' message.
     */
    #[Override]
    public function lead(): string
    {
        return 'A Repository reads and writes entities (#388): %s.';
    }

    /**
     * @return string The errors' identifier.
     */
    #[Override]
    public function identifier(): string
    {
        return 'aic.repositoryShape';
    }

    /**
     * @param ClassReflection $classReflection The class.
     * @param Scope           $scope           Where it is.
     *
     * @return list<string> Each class a public method answers that a Repository may not, in words.
     */
    private function answers(ClassReflection $classReflection, Scope $scope): array
    {
        $broken = [];

        foreach ($this->kindTypes->answeredClasses($classReflection, $scope) as [$method, $answered]) {
            if ($answered === Row::class || preg_match(self::MODULE_ANSWERS, $answered) === 1) {
                continue;
            }

            $broken[] = sprintf('%s() answers %s; a Repository answers scalars, arrays, rows or entity classes', $method, $answered);
        }

        return $broken;
    }
}
