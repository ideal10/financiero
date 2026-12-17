<?php

declare(strict_types=1);

namespace App\Console\Rector;

use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp\Equal;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\BinaryOp\NotEqual;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ElseIf_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\If_;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Puts the failure response of the legacy controllers first, as a guard.
 *
 * The controllers moved from Controladores/ build their JSON answer in nested
 * if/else blocks whose `else` only sets the failure (`$arrResponse =
 * ["status" => false, ...]`), so each failure sits far from the condition it
 * belongs to:
 *
 *   if (!empty($request)) {          if (empty($request)) {
 *       if ($deleted == "ok") {          $arrResponse = ["status" => false, "msg" => "No existe"];
 *           $arrResponse = [true];   →  } elseif ($deleted != "ok") {
 *       } else {                         $arrResponse = ["status" => false, "msg" => "No se eliminó"];
 *           $arrResponse = [false];  } else {
 *       }                                $arrResponse = ["status" => true];
 *   } else {                         }
 *       $arrResponse = [false];
 *   }
 *
 * A failure branch may do simple work before setting the response (`rollBack()`,
 * forgetting a draft): any run of plain statements, without control flow,
 * that ends in the failure assignment.
 *
 * Only the order changes: the condition is negated and the branches are
 * swapped, and an `else` holding nothing but another such `if` becomes an
 * `elseif`. No early return is added, so whatever follows the block (the
 * `echo json_encode($arrResponse)`) runs as before. A condition is negated
 * only in ways that are exact in PHP: a leading `!` is dropped, `==`/`!=` and
 * `===`/`!==` are swapped, anything else is wrapped in `!(...)` (`>` never
 * becomes `<=`, which differs for null, arrays and NAN).
 */
final class InvertFailureResponseGuardRector extends AbstractRector
{
    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Put the "status" => false response first, as a guard', [
            new CodeSample(
                'if ($ok) { $arrResponse = ["status" => true]; } else { $arrResponse = ["status" => false]; }',
                'if (!$ok) { $arrResponse = ["status" => false]; } else { $arrResponse = ["status" => true]; }',
            ),
        ]);
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [If_::class];
    }

    /**
     * @param  If_  $node
     */
    public function refactor(Node $node): ?Node
    {
        $changed = $this->invert($node);
        while ($node->else !== null && count($node->else->stmts) === 1 && $node->else->stmts[0] instanceof If_) {
            $inner = $node->else->stmts[0];
            $this->invert($inner);
            if (! $this->isFailure($inner->stmts)) {
                break;
            }
            $elseIf = new ElseIf_($inner->cond, $inner->stmts);
            $elseIf->setAttribute('comments', $inner->getComments());
            $node->elseifs = [...$node->elseifs, $elseIf, ...$inner->elseifs];
            $node->else = $inner->else;
            $changed = true;
        }

        return $changed ? $node : null;
    }

    /**
     * Swaps the branches of an if/else whose else is a failure branch.
     */
    private function invert(If_ $if): bool
    {
        if ($if->elseifs !== [] || $if->else === null || ! $this->isFailure($if->else->stmts) || $this->isFailure($if->stmts)) {
            return false;
        }
        $if->cond = $this->negate($if->cond);
        [$if->stmts, $if->else->stmts] = [$if->else->stmts, $if->stmts];

        return true;
    }

    /**
     * Plain statements (no if, loop, try, return…) ending in
     * `$arrResponse = [..., "status" => false, ...]`.
     *
     * @param  list<Stmt>  $stmts
     */
    private function isFailure(array $stmts): bool
    {
        if ($stmts === []) {
            return false;
        }
        foreach ($stmts as $stmt) {
            if (! $stmt instanceof Expression) {
                return false;
            }
        }
        $last = $stmts[count($stmts) - 1];
        if (! $last->expr instanceof Assign) {
            return false;
        }
        $assign = $last->expr;
        if (! $assign->var instanceof Variable || $assign->var->name !== 'arrResponse' || ! $assign->expr instanceof Array_) {
            return false;
        }
        foreach ($assign->expr->items as $item) {
            if ($item instanceof ArrayItem && $item->key instanceof String_ && $item->key->value === 'status'
                && $item->value instanceof ConstFetch && strtolower($item->value->name->toString()) === 'false') {
                return true;
            }
        }

        return false;
    }

    private function negate(Expr $cond): Expr
    {
        return match (true) {
            $cond instanceof BooleanNot => $cond->expr,
            $cond instanceof Equal => new NotEqual($cond->left, $cond->right),
            $cond instanceof NotEqual => new Equal($cond->left, $cond->right),
            $cond instanceof Identical => new NotIdentical($cond->left, $cond->right),
            $cond instanceof NotIdentical => new Identical($cond->left, $cond->right),
            default => new BooleanNot($cond),
        };
    }
}
