<?php

declare(strict_types=1);

namespace Gates\PhpStan;

use InvalidArgumentException;
use PHPStan\Reflection\ReflectionProvider;

/**
 * Constructs the kind rules (#387, #388) with PHPStan's reflection service and their readers, through the real
 * container as `RuleFactory` constructs the other rules that read classes.
 */
final readonly class KindRuleFactory
{
    /**
     * @param string             $class              The rule class selected by the consumed configuration.
     * @param ReflectionProvider $reflectionProvider PHPStan's reflection service.
     *
     * @throws InvalidArgumentException When a registration names an unsupported rule.
     *
     * @return KindContractRule|KindNewRule|KindShapeRule|PlainKindShapeRule The rule.
     */
    public function __invoke(
        string $class,
        ReflectionProvider $reflectionProvider,
    ): KindContractRule|KindNewRule|KindShapeRule|PlainKindShapeRule {
        return match ($class) {
            KindContractRule::class => new KindContractRule($reflectionProvider),
            KindNewRule::class => new KindNewRule($reflectionProvider),
            KindShapeRule::class => new KindShapeRule(new KindTypes()),
            PlainKindShapeRule::class => new PlainKindShapeRule(new KindTypes(), [
                new RepositoryShape(new KindTypes()),
                new EntityShape(new KindTypes(), new KindValues()),
                new ComponentShape($reflectionProvider, new KindTypes(), new KindValues()),
            ]),
            default => throw new InvalidArgumentException('Unsupported kind rule registration: ' . $class),
        };
    }
}
