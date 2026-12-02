<?php

declare(strict_types=1);

namespace Gates\PhpStan;

use Override;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;

use function str_replace;

/**
 * The plain kinds' shapes (gate:8, #388): each class is held by every shape
 * that claims its place, a Repository (`aic.repositoryShape`), an entity
 * class or a theme's component value class (`aic.entityShape`) and a theme
 * component or layout (`aic.componentShape`).
 *
 * @implements Rule<InClassNode>
 */
final readonly class PlainKindShapeRule implements Rule
{
    /**
     * @param KindTypes       $kindTypes  Reads the class and builds the errors.
     * @param list<KindShape> $kindShapes The shapes.
     */
    public function __construct(
        private KindTypes $kindTypes,
        private array $kindShapes,
    ) {
    }

    /**
     * @return class-string<InClassNode> The node this rule inspects.
     */
    #[Override]
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /**
     * @param InClassNode $node  A class.
     * @param Scope       $scope Where it is.
     *
     * @return list<IdentifierRuleError> One error per rule a shape that holds the class finds broken.
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $classLike = $this->kindTypes->plainClass($node);

        if ($classLike === null) {
            return [];
        }

        $kindSubject = new KindSubject($node->getClassReflection(), $classLike, $scope, str_replace('\\', '/', $scope->getFile()));
        $errors = [];

        foreach ($this->kindShapes as $kindShape) {
            if (!$kindShape->held($kindSubject)) {
                continue;
            }

            $broken = $kindShape->broken($kindSubject);
            $errors = [...$errors, ...$this->kindTypes->errors($broken, $kindShape->lead(), $kindShape->identifier())];
        }

        return $errors;
    }
}
