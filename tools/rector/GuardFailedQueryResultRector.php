<?php

declare(strict_types=1);

namespace Tools\Rector;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Instanceof_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar;
use PhpParser\PrettyPrinter\Standard;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Keeps the mysqli result functions returning what PHP 7 returned when the
 * query before them failed.
 *
 * The legacy pages run with mysqli_report(MYSQLI_REPORT_OFF), so a failed
 * mysqli_query() returns false. PHP 7 only warned when mysqli_fetch_row() and
 * friends got that false, and returned null; PHP 8 throws a TypeError, so a
 * report with one bad query (an empty filter, a typo in a column) dies:
 *
 *   mysqli_fetch_row($res)
 *     → $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null
 *   mysqli_fetch_assoc(mysqli_query($link, $sql))
 *     → ($legacyQueryResult = mysqli_query($link, $sql)) instanceof \mysqli_result
 *        ? mysqli_fetch_assoc($legacyQueryResult) : null
 *
 * null is what PHP 7 returned for every one of these functions, including
 * mysqli_num_rows(), so the result is the PHP 7 one in every case. Calls
 * already guarded by a ternary or && on the same argument are left alone.
 */
final class GuardFailedQueryResultRector extends AbstractRector
{
    public const TEMPORARY_VARIABLE = 'legacyQueryResult';

    private const GUARDED = 'failedQueryResultGuarded';

    /**
     * Functions whose first parameter is a mysqli_result.
     */
    private const RESULT_FUNCTIONS = [
        'mysqli_fetch_row', 'mysqli_fetch_assoc', 'mysqli_fetch_array', 'mysqli_fetch_object',
        'mysqli_fetch_all', 'mysqli_fetch_column', 'mysqli_fetch_field', 'mysqli_fetch_fields',
        'mysqli_fetch_field_direct', 'mysqli_fetch_lengths', 'mysqli_num_rows', 'mysqli_num_fields',
        'mysqli_data_seek', 'mysqli_field_seek', 'mysqli_field_tell', 'mysqli_free_result',
    ];

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Guard mysqli result functions against a failed query as PHP 7 behaved', [
            new CodeSample(
                '$row = mysqli_fetch_row($res);',
                '$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;',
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

        if (! $node->name instanceof Name || ! in_array(strtolower($node->name->toString()), self::RESULT_FUNCTIONS, true)) {
            return null;
        }

        $args = $node->args;
        if ($args === [] || ! $args[0] instanceof Arg || $args[0]->unpack || $args[0]->name !== null) {
            return null;
        }

        $result = $args[0]->value;
        $node->setAttribute(self::GUARDED, true);

        if ($this->isReusable($result)) {
            $condition = new Instanceof_(clone $result, new FullyQualified('mysqli_result'));
        } else {
            $temporary = new Variable(self::TEMPORARY_VARIABLE);
            $args[0]->value = $temporary;
            $condition = new Instanceof_(new Assign(clone $temporary, $result), new FullyQualified('mysqli_result'));
        }

        return new Ternary($condition, $node, new ConstFetch(new Name('null')));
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
     * Marks the result-function calls in $guarded whose argument $condition
     * already checks ($res, $res instanceof mysqli_result, and && chains of
     * those), so code guarded by hand or by this rule is left alone.
     */
    private function markGuardedBy(Expr $condition, Node $guarded): void
    {
        $checked = [];
        $this->collectCheckedResults($condition, $checked);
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
    private function collectCheckedResults(Expr $condition, array &$checked): void
    {
        if ($condition instanceof BooleanAnd) {
            $this->collectCheckedResults($condition->left, $checked);
            $this->collectCheckedResults($condition->right, $checked);

            return;
        }
        if ($condition instanceof Instanceof_) {
            $condition = $condition->expr;
        }
        if ($condition instanceof Assign) {
            $condition = $condition->var;
        }
        if ($this->isReusable($condition)) {
            $checked[$this->printExpr($condition)] = true;
        }
    }

    private function printExpr(Expr $expr): string
    {
        return (new Standard)->prettyPrintExpr($expr);
    }
}
