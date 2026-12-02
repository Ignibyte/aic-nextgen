<?php

declare(strict_types=1);

namespace Gates\PhpStan;

use AIC\Notification\Application\Notifier;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function in_array;
use function preg_match;
use function str_contains;
use function str_replace;

/**
 * A module sends a notification only from its `src/Service/` (gate:8, #388,
 * `aic.notificationPlace`), where it is built: a controller hands a Service
 * the values, a Repository and an entity class send nothing.
 *
 * @implements Rule<MethodCall>
 */
final readonly class NotifierCallRule implements Rule
{
    /**
     * @return class-string<MethodCall> The node this rule inspects.
     */
    #[Override]
    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    /**
     * @param MethodCall $node  A method call.
     * @param Scope      $scope Where it is.
     *
     * @return list<IdentifierRuleError> The error for a `Notifier::send()` outside a module's Services; none otherwise.
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $path = str_replace('\\', '/', $scope->getFile());

        if (
            !$node->name instanceof Identifier || $node->name->toLowerString() !== 'send' || !str_contains($path, '/modules/')
            || preg_match('#/modules/[^/]+/src/Service/#', $path) === 1
        ) {
            return [];
        }

        return in_array(Notifier::class, $scope->getType($node->var)->getObjectClassNames(), true)
            ? [
                RuleErrorBuilder::message('A module sends a notification only from its src/Service/ (#388).')
                    ->identifier('aic.notificationPlace')
                    ->build(),
            ]
            : [];
    }
}
