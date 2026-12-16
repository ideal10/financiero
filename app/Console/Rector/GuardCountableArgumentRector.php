<?php

declare(strict_types=1);

namespace App\Console\Rector;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\BinaryOp\Coalesce;
use PhpParser\Node\Expr\Cast\Array_ as ArrayCast;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\PrettyPrinter\Standard;
use PHPStan\Type\ObjectType;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Keeps count(), sizeof() and array_filter() working when the value passed
 * is not an array: a query that failed, a list that was never filled, a
 * model that returned null or false.
 *
 * PHP 7 only warned there (count() returned 0 for null and 1 for a scalar,
 * array_filter() returned null); PHP 8 throws a TypeError and the page dies.
 * GuardLegacyArrayArgumentRector covers request and session data; this rule
 * covers every other value whose type is not certainly an array, as
 * upstream/feature/migracion-php-8.2 did by hand:
 *
 *   count($rows)          → count(is_countable($rows) ? $rows : (array) $rows)
 *   count($row[0])        → count((array) $row[0])   (when it cannot be an object)
 *   array_filter($rows, $f) → is_array($rows) ? array_filter($rows, $f) : []
 *
 * (array) gives PHP 7's count() for null, scalars and arrays; is_countable()
 * keeps Countable objects counted by their own count(). array_filter() falls
 * back to [] rather than PHP 7's null, because its result is passed on to
 * current(), count() or foreach, which also throw on null in PHP 8.
 */
final class GuardCountableArgumentRector extends AbstractRector
{
    public const TEMPORARY_VARIABLE = 'legacyCountable';

    private const GUARDED = 'countableArgumentGuarded';

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Guard count(), sizeof() and array_filter() against values that are not arrays', [
            new CodeSample(
                '$total = count($rows);',
                '$total = count(is_countable($rows) ? $rows : (array) $rows);',
            ),
        ]);
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [Ternary::class, BooleanAnd::class, FuncCall::class];
    }

    /**
     * @param  Ternary|BooleanAnd|FuncCall  $node
     */
    public function refactor(Node $node): ?Node
    {
        if ($node instanceof Ternary) {
            if ($node->if !== null) {
                $this->markGuardedBy($node->cond, $node->if);
            }

            return null;
        }
        if ($node instanceof BooleanAnd) {
            $this->markGuardedBy($node->left, $node->right);

            return null;
        }

        if ($node->isFirstClassCallable() || $node->getAttribute(self::GUARDED) === true) {
            return null;
        }
        $args = $node->args;
        if ($args === [] || ! $args[0] instanceof Arg || $args[0]->unpack || $args[0]->name !== null) {
            return null;
        }
        $value = $args[0]->value;

        if ($this->isNames($node, ['count', 'sizeof'])) {
            return $this->guardCount($node, $args[0], $value);
        }
        if ($this->isName($node, 'array_filter')) {
            return $this->guardArrayFilter($node, $args[0], $value);
        }

        return null;
    }

    private function guardCount(FuncCall $node, Arg $arg, Expr $value): ?FuncCall
    {
        if ($this->isSafeArgument($value)) {
            return null;
        }
        $type = $this->getType($value);
        if ($type->isArray()->yes() || (new ObjectType('Countable'))->isSuperTypeOf($type)->yes()) {
            return null;
        }

        $node->setAttribute(self::GUARDED, true);
        if ($type->isObject()->no()) {
            $arg->value = new ArrayCast($value);

            return $node;
        }

        [$first, $again] = $this->readTwice($value);
        $arg->value = new Ternary(
            new FuncCall(new Name('is_countable'), [new Arg($first)]),
            $again,
            new ArrayCast(clone $again),
        );

        return $node;
    }

    private function guardArrayFilter(FuncCall $node, Arg $arg, Expr $value): ?Ternary
    {
        if ($this->isSafeArgument($value) || $this->getType($value)->isArray()->yes()) {
            return null;
        }

        $node->setAttribute(self::GUARDED, true);
        [$first, $again] = $this->readTwice($value);
        $arg->value = $again;

        return new Ternary(
            new FuncCall(new Name('is_array'), [new Arg($first)]),
            $node,
            new Array_([], ['kind' => Array_::KIND_SHORT]),
        );
    }

    /**
     * Literal arrays, casts, and guards already in place: `$x ?? []`, and
     * `is_countable($x) ? $x : (array) $x` / `is_array($x) ? $x : []`.
     */
    private function isSafeArgument(Expr $value): bool
    {
        if ($value instanceof Array_ || $value instanceof ArrayCast) {
            return true;
        }
        if ($value instanceof Ternary && $value->cond instanceof FuncCall && $this->isNames($value->cond, ['is_array', 'is_countable'])) {
            return true;
        }

        return $value instanceof Coalesce && $value->right instanceof Array_;
    }

    /**
     * The value for the check and the value for the call: the expression
     * twice when it can be read twice, a temporary assigned in the check
     * otherwise.
     *
     * @return array{Expr, Expr}
     */
    private function readTwice(Expr $value): array
    {
        if ($this->isReusable($value)) {
            return [$value, clone $value];
        }
        $temporary = new Variable(self::TEMPORARY_VARIABLE);

        return [new Assign($temporary, $value), clone $temporary];
    }

    /**
     * A variable, property or array element that can be read twice with the
     * same value and no side effects.
     */
    private function isReusable(Expr $expr): bool
    {
        if ($expr instanceof Variable) {
            return is_string($expr->name);
        }
        if ($expr instanceof PropertyFetch) {
            return $expr->name instanceof Identifier && $this->isReusable($expr->var);
        }
        if ($expr instanceof StaticPropertyFetch) {
            return $expr->class instanceof Name && $expr->name instanceof Identifier;
        }
        if ($expr instanceof ArrayDimFetch) {
            return $expr->dim !== null
                && ($expr->dim instanceof Scalar || $expr->dim instanceof ConstFetch || $this->isReusable($expr->dim))
                && $this->isReusable($expr->var);
        }

        return false;
    }

    /**
     * Marks the calls in $guarded whose first argument $condition already
     * checks with is_array() or is_countable(), so guards written by hand
     * (`is_array($x) && count($x)`, `is_array($x) ? count($x) : 0`) and by
     * this rule are left alone.
     */
    private function markGuardedBy(Expr $condition, Node $guarded): void
    {
        $checked = [];
        $this->collectChecked($condition, $checked);
        if ($checked === []) {
            return;
        }

        $this->traverseNodesWithCallable($guarded, function (Node $inner) use ($checked): null {
            if ($inner instanceof FuncCall && isset($inner->getArgs()[0]) && isset($checked[$this->printExpr($inner->getArgs()[0]->value)])) {
                $inner->setAttribute(self::GUARDED, true);
            }

            return null;
        });
    }

    /**
     * @param  array<string, true>  $checked
     */
    private function collectChecked(Expr $condition, array &$checked): void
    {
        if ($condition instanceof BooleanAnd) {
            $this->collectChecked($condition->left, $checked);
            $this->collectChecked($condition->right, $checked);

            return;
        }
        if ($condition instanceof FuncCall && $this->isNames($condition, ['is_array', 'is_countable']) && isset($condition->getArgs()[0])) {
            $checked[$this->printExpr($this->unwrapCoalesce($condition->getArgs()[0]->value))] = true;
        }
    }

    private function unwrapCoalesce(Expr $expr): Expr
    {
        return $expr instanceof Coalesce ? $expr->left : $expr;
    }

    private function printExpr(Expr $expr): string
    {
        return (new Standard())->prettyPrintExpr($expr);
    }
}
