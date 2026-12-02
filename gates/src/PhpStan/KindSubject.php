<?php

declare(strict_types=1);

namespace Gates\PhpStan;

use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;

/**
 * The class a kind shape judges (#388): its reflection, its syntax, where it is and its file's path.
 */
final readonly class KindSubject
{
    /**
     * @param ClassReflection $classReflection The class.
     * @param Class_          $class           Its syntax.
     * @param Scope           $scope           Where it is.
     * @param string          $path            Its file, with forward slashes.
     */
    public function __construct(
        public ClassReflection $classReflection,
        public Class_ $class,
        public Scope $scope,
        public string $path,
    ) {
    }
}
