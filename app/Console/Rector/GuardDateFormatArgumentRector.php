<?php

declare(strict_types=1);

namespace App\Console\Rector;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\BinaryOp\NotEqual;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar;
use PhpParser\PrettyPrinter\Standard;
use PHPStan\Type\ObjectType;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Keeps date_format() returning what PHP 7 returned when the date before it
 * could not be parsed.
 *
 * date_create() returns false for an empty or malformed date (an unset
 * filter, a 0000-00-00 column). PHP 7 only warned when date_format() got
 * that false, and returned false, which prints as an empty string; PHP 8
 * throws a TypeError and the report dies:
 *
 *   date_format(date_create($fecha), 'd/m/Y')
 *     → ($legacyDate = date_create($fecha)) instanceof \DateTimeInterface
 *        ? date_format($legacyDate, 'd/m/Y') : false
 *   date_format($fecha, 'd/m/Y')
 *     → $fecha instanceof \DateTimeInterface ? date_format($fecha, 'd/m/Y') : false
 *
 * Values that are certainly a DateTimeInterface, and calls already guarded
 * by a ternary on the same value, are left alone.
 */
final class GuardDateFormatArgumentRector extends AbstractRector
{
    public const TEMPORARY_VARIABLE = 'legacyDate';

    private const GUARDED = 'dateFormatArgumentGuarded';

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Guard date_format() against a date that could not be parsed as PHP 7 behaved', [
            new CodeSample(
                'echo date_format(date_create($fecha), "d/m/Y");',
                'echo ($legacyDate = date_create($fecha)) instanceof \DateTimeInterface ? date_format($legacyDate, "d/m/Y") : false;',
            ),
        ]);
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [Ternary::class, FuncCall::class];
    }

    /**
     * @param  Ternary|FuncCall  $node
     */
    public function refactor(Node $node): ?Node
    {
        if ($node instanceof Ternary) {
            $this->markGuarded($node);

            return null;
        }

        if ($node->isFirstClassCallable() || $node->getAttribute(self::GUARDED) === true || ! $this->isName($node, 'date_format')) {
            return null;
        }
        $args = $node->args;
        if ($args === [] || ! $args[0] instanceof Arg || $args[0]->unpack || $args[0]->name !== null) {
            return null;
        }
        $value = $args[0]->value;
        if ((new ObjectType('DateTimeInterface'))->isSuperTypeOf($this->getType($value))->yes()) {
            return null;
        }

        $node->setAttribute(self::GUARDED, true);
        if ($this->isReusable($value)) {
            $condition = new Instanceof_(clone $value, new FullyQualified('DateTimeInterface'));
        } else {
            $temporary = new Variable(self::TEMPORARY_VARIABLE);
            $args[0]->value = $temporary;
            $condition = new Instanceof_(new Assign(clone $temporary, $value), new FullyQualified('DateTimeInterface'));
        }

        return new Ternary($condition, $node, new ConstFetch(new Name('false')));
    }

    /**
     * Marks the date_format() calls in the true branch of a ternary whose
     * condition already checks their date (`$d instanceof \DateTimeInterface`,
     * `$d !== false`, `$d`, alone or in an && chain), as the guards this rule
     * and upstream wrote.
     */
    private function markGuarded(Ternary $node): void
    {
        if ($node->if === null) {
            return;
        }
        $checked = [];
        $this->collectChecked($node->cond, $checked);
        if ($checked === []) {
            return;
        }

        $this->traverseNodesWithCallable($node->if, function (Node $inner) use ($checked): null {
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
        if ($condition instanceof Instanceof_) {
            $condition = $condition->expr;
        } elseif ($condition instanceof NotIdentical || $condition instanceof NotEqual) {
            $condition = $condition->left;
        }
        if ($condition instanceof Assign) {
            $condition = $condition->var;
        }
        $checked[$this->printExpr($condition)] = true;
    }

    private function isReusable(Expr $expr): bool
    {
        if ($expr instanceof Variable) {
            return is_string($expr->name);
        }
        if ($expr instanceof PropertyFetch) {
            return $expr->name instanceof Identifier && $this->isReusable($expr->var);
        }
        if ($expr instanceof ArrayDimFetch) {
            return $expr->dim !== null
                && ($expr->dim instanceof Scalar || $expr->dim instanceof ConstFetch || $this->isReusable($expr->dim))
                && $this->isReusable($expr->var);
        }

        return false;
    }

    private function printExpr(Expr $expr): string
    {
        return (new Standard())->prettyPrintExpr($expr);
    }
}
