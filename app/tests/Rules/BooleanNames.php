<?php

declare(strict_types=1);

namespace Tests\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * Names of values that are only true or false: claude/main/coding.md. PHPStan knows the type even where it is not written.
 *
 * @implements Rule<Node>
 */
final class BooleanNames implements Rule
{
    /** For names in camel case and in snake case */
    public const string PATTERN = '/^(?:is|has|can|may|must|should|was|in)(?:[A-Z_]|$)/';

    public function getNodeType(): string
    {
        return Node::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        [$name, $type] = match (true) {
            $node instanceof Expr\Assign => [self::findName($node->var), $scope->getType($node->expr)],
            $node instanceof Node\ArrayItem => [self::findKey($node->key), $scope->getType($node->value)],
            $node instanceof Node\Param && $node->type && $node->var instanceof Expr\Variable
                => [$node->var->name, $scope->getFunctionType($node->type, false, false)],
            $node instanceof Node\Stmt\Property && $node->type
                => [$node->props[0]->name->name, $scope->getFunctionType($node->type, false, false)],
            default => [null, null],
        };
        if (!is_string($name) || !$type instanceof Type || !TypeCombinator::removeNull($type)->isBoolean()->yes()) {
            return [];
        }

        return preg_match(self::PATTERN, $name)
            ? []
            : [
                RuleErrorBuilder::message("The name \"$name\" does not show that the value is true or false.")
                    ->identifier('demo.booleanName')
                    ->build(),
            ];
    }

    private static function findName(Expr $target): ?string
    {
        return match (true) {
            $target instanceof Expr\Variable && is_string($target->name) => $target->name,
            $target instanceof Expr\PropertyFetch && $target->name instanceof Node\Identifier => $target->name->name,
            $target instanceof Expr\ArrayDimFetch => self::findKey($target->dim),
            default => null,
        };
    }

    /** Environment variables (in capital letters) and options of commands ("--admin") have their own style. A setting such as "agent.is_on" counts by its last part. */
    private static function findKey(?Expr $key): ?string
    {
        return $key instanceof String_ && $key->value !== strtoupper($key->value) && !str_starts_with($key->value, '-')
            ? array_last(explode('.', $key->value))
            : null;
    }
}
