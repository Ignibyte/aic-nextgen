<?php

declare(strict_types=1);

namespace Gates\PhpStan;

use AIC\Controller\Application\PageDocuments;
use AIC\Controller\Contracts\ApiResponse;
use AIC\Controller\Contracts\CommandResponse;
use AIC\Controller\Contracts\JobResponse;
use AIC\Controller\Contracts\PageResponse;
use AIC\Controller\Contracts\SocketResponse;
use AIC\Controller\Contracts\StreamResponse;
use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassMethodNode;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Type;
use Psr\Http\Message\MessageInterface;

use function preg_match;
use function sprintf;
use function str_replace;

/**
 * A Service or Form takes typed values and returns values (gate:8, #387): in
 * a module's `src/Service/` or `src/Form/`, no method's parameter (promoted
 * ones included) or return names a PSR-7 request or response, a kind's sealed
 * response, or `PageDocuments`. The controller owns the request and its
 * response: it reads `InputValues` and wraps what its Forms and Services answer.
 *
 * @implements Rule<InClassMethodNode>
 */
final readonly class KindContractRule implements Rule
{
    /**
     * What a Service or Form may not name, each with every class implementing it.
     */
    private const array REFUSED = [
        ApiResponse::class,
        CommandResponse::class,
        JobResponse::class,
        MessageInterface::class,
        PageDocuments::class,
        PageResponse::class,
        SocketResponse::class,
        StreamResponse::class,
    ];

    /**
     * @param ReflectionProvider $reflectionProvider Reads the classes a type names.
     */
    public function __construct(
        private ReflectionProvider $reflectionProvider,
    ) {
    }

    /**
     * @return class-string<InClassMethodNode> The node this rule inspects.
     */
    #[Override]
    public function getNodeType(): string
    {
        return InClassMethodNode::class;
    }

    /**
     * @param InClassMethodNode $node  A method, in its class.
     * @param Scope             $scope Where it is.
     *
     * @return list<IdentifierRuleError> One error per parameter or return that names a refused type.
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (!self::inPlainKind($scope->getFile())) {
            return [];
        }

        $phpMethodFromParserNodeReflection = $node->getMethodReflection();
        $extendedParametersAcceptor = $phpMethodFromParserNodeReflection->getOnlyVariant();
        $errors = $this->errors($phpMethodFromParserNodeReflection->getName() . '() returns', $extendedParametersAcceptor->getReturnType());

        foreach ($extendedParametersAcceptor->getParameters() as $extendedParameterReflection) {
            $named = $phpMethodFromParserNodeReflection->getName() . '() parameter $' . $extendedParameterReflection->getName() . ' names';
            $errors = [...$errors, ...$this->errors($named, $extendedParameterReflection->getType())];
        }

        return $errors;
    }

    /**
     * @param string $where What names the type, for the message.
     * @param Type   $type  The type.
     *
     * @return list<IdentifierRuleError> One error per refused class it names.
     */
    private function errors(string $where, Type $type): array
    {
        $errors = [];

        foreach ($type->getReferencedClasses() as $class) {
            if (!$this->refused($class)) {
                continue;
            }

            $errors[] = RuleErrorBuilder::message(sprintf(
                'A Service or Form takes values and returns values (#387): %s %s; the controller reads the request'
                    . ' (RequestInputs) and builds the response.',
                $where,
                $class,
            ))->identifier('aic.kindContract')->build();
        }

        return $errors;
    }

    /**
     * @param string $class A class a type names.
     *
     * @return bool Whether it is a refused type or implements one.
     */
    private function refused(string $class): bool
    {
        if (!$this->reflectionProvider->hasClass($class)) {
            return false;
        }

        $classReflection = $this->reflectionProvider->getClass($class);

        foreach (self::REFUSED as $refused) {
            $refusedReflection = $this->reflectionProvider->getClass($refused);

            if ($classReflection->getName() === $refused || $classReflection->isSubclassOfClass($refusedReflection)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param string $file A file's path.
     *
     * @return bool Whether it is in a module's `src/Service/` or `src/Form/`.
     */
    private static function inPlainKind(string $file): bool
    {
        return preg_match('#/modules/[^/]+/src/(Service|Form)/#', str_replace('\\', '/', $file)) === 1;
    }
}
