<?php

declare(strict_types=1);

namespace IanFlanagan\PhpstanRules\NoConcreteTypeTestsOnOpenInterfaces;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\Equal;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\BinaryOp\NotEqual;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Expr\Match_;
use PhpParser\Node\Identifier;
use PhpParser\Node\MatchArm;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Case_;
use PhpParser\Node\Stmt\Switch_;

/**
 * A test of whether a value is of a class that the code names
 */
final readonly class ClassTest
{
    /**
     * @param string $form how it is written: `instanceof`, `className` or `isA`
     */
    private function __construct(public Expr $value, public Name $class, public string $form)
    {
    }

    /**
     * The tests that the node itself makes, not those in the nodes below it
     *
     * @return list<self>
     */
    public static function in(Node $node): array
    {
        return match (true) {
            $node instanceof Instanceof_ => $node->class instanceof Name ? [new self($node->expr, $node->class, 'instanceof')] : [],
            $node instanceof Identical,
            $node instanceof NotIdentical,
            $node instanceof Equal,
            $node instanceof NotEqual => [...self::ofClassNames($node->left, [$node->right]), ...self::ofClassNames($node->right, [$node->left])],
            $node instanceof Match_ => self::ofClassNames($node->cond, array_merge(...array_map(
                static fn (MatchArm $arm): array => $arm->conds ?? [],
                $node->arms,
            ))),
            $node instanceof Switch_ => self::ofClassNames($node->cond, array_map(
                static fn (Case_ $case): ?Expr => $case->cond,
                $node->cases,
            )),
            $node instanceof FuncCall => self::ofIsA($node),
            default => [],
        };
    }

    /**
     * One test for each `Foo::class` that the class name `$value::class` or `get_class($value)` is
     * compared with
     *
     * @param array<?Expr> $comparedWith
     * @return list<self>
     */
    private static function ofClassNames(Expr $subject, array $comparedWith): array
    {
        $value = match (true) {
            $subject instanceof ClassConstFetch => $subject->class instanceof Expr && self::isClassKeyword($subject) ? $subject->class : null,
            $subject instanceof FuncCall => self::isCallOf($subject, 'get_class') ? self::argument($subject, 0) : null,
            default => null,
        };

        if ($value === null) {
            return [];
        }

        $tests = [];

        foreach ($comparedWith as $expression) {
            $class = self::namedClass($expression);

            if ($class !== null) {
                $tests[] = new self($value, $class, 'className');
            }
        }

        return $tests;
    }

    /**
     * @return list<self>
     */
    private static function ofIsA(FuncCall $call): array
    {
        if (! self::isCallOf($call, 'is_a')) {
            return [];
        }

        $value = self::argument($call, 0);
        $class = self::namedClass(self::argument($call, 1));

        return $value === null || $class === null ? [] : [new self($value, $class, 'isA')];
    }

    /**
     * The class that a `Foo::class` names
     */
    private static function namedClass(?Expr $expression): ?Name
    {
        return $expression instanceof ClassConstFetch && $expression->class instanceof Name && self::isClassKeyword($expression)
            ? $expression->class
            : null;
    }

    private static function isClassKeyword(ClassConstFetch $fetch): bool
    {
        return $fetch->name instanceof Identifier && $fetch->name->toLowerString() === 'class';
    }

    private static function isCallOf(FuncCall $call, string $function): bool
    {
        return $call->name instanceof Name
            && $call->name->toLowerString() === $function
            && ! $call->isFirstClassCallable();
    }

    /**
     * The argument at the position, or null where there is none, or where it is unpacked or named, so
     * that which parameter it is for isn't plain. PHP allows neither before one that is not.
     */
    private static function argument(FuncCall $call, int $position): ?Expr
    {
        $values = array_map(
            static fn (Arg $argument): ?Expr => $argument->unpack || $argument->name !== null ? null : $argument->value,
            $call->getArgs(),
        );

        return $values[$position] ?? null;
    }
}
