<?php

declare(strict_types=1);

namespace Gates\PhpStan;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\MethodCallableNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;

/**
 * Module code runs no SQL (#358), through a first-class callable too:
 * `$database->execute(...)` is refused as the call itself is.
 *
 * @implements Rule<MethodCallableNode>
 */
final readonly class ModuleSqlCallableRule implements Rule
{
    /**
     * @param ModuleSqlCalls $moduleSqlCalls The check.
     */
    public function __construct(
        private ModuleSqlCalls $moduleSqlCalls,
    ) {
    }

    /**
     * @return class-string<MethodCallableNode> The node this rule inspects.
     */
    #[Override]
    public function getNodeType(): string
    {
        return MethodCallableNode::class;
    }

    /**
     * @param MethodCallableNode $node  A first-class callable method.
     * @param Scope              $scope Where it is.
     *
     * @return list<IdentifierRuleError> One error when module code takes a method that takes SQL text.
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return $this->moduleSqlCalls->errors($node->getVar(), $node->getName(), $scope);
    }
}
