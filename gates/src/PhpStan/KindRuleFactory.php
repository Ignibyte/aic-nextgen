<?php

declare(strict_types=1);

namespace Gates\PhpStan;

use PHPStan\Reflection\ReflectionProvider;

/**
 * Constructs `KindContractRule` (#387) with PHPStan's reflection service, through the real container as
 * `RuleFactory` constructs the other rules that read classes.
 */
final readonly class KindRuleFactory
{
    /**
     * @param ReflectionProvider $reflectionProvider PHPStan's reflection service.
     *
     * @return KindContractRule The rule.
     */
    public function __invoke(ReflectionProvider $reflectionProvider): KindContractRule
    {
        return new KindContractRule($reflectionProvider);
    }
}
