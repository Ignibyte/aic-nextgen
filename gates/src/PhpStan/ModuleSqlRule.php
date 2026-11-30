<?php

declare(strict_types=1);

namespace Gates\PhpStan;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;

/**
 * Module code runs no SQL (#358): a method call that hands SQL text to the
 * database, or makes a view outside a history migration, is refused once the
 * app keeps `config/module-sql.php`.
 *
 * @implements Rule<MethodCall>
 */
final readonly class ModuleSqlRule implements Rule
{
    /**
     * @param ModuleSqlCalls $moduleSqlCalls The check.
     */
    public function __construct(
        private ModuleSqlCalls $moduleSqlCalls,
    ) {
    }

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
     * @return list<IdentifierRuleError> One error when module code calls a method that takes SQL text.
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        return $this->moduleSqlCalls->errors($node->var, $node->name, $scope);
    }
}
