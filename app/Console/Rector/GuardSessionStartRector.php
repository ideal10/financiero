<?php

declare(strict_types=1);

namespace App\Console\Rector;

use PhpParser\Node;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\ErrorSuppress;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\If_;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Starts the session only when none is active yet.
 *
 * comun.inc, funciones.inc and Librerias/core/Helpers.php already start the
 * session, so the session_start() most legacy pages call right after
 * including them is ignored with an E_NOTICE. With display_errors on (the
 * dev image), that notice is output before the page's own headers and
 * breaks redirects and PDF exports:
 *
 *   session_start(); → if (session_status() === PHP_SESSION_NONE) { session_start(); }
 *
 * The session is the same either way; only the notice goes away. Calls used
 * as an expression (if (!session_start())) are left alone.
 */
final class GuardSessionStartRector extends AbstractRector
{
    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Start the session only when none is active yet', [
            new CodeSample(
                'session_start();',
                'if (session_status() === PHP_SESSION_NONE) { session_start(); }',
            ),
        ]);
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [If_::class, Expression::class];
    }

    /**
     * @param  If_|Expression  $node
     */
    public function refactor(Node $node): ?Node
    {
        if ($node instanceof If_) {
            if ($this->checksSessionStatus($node)) {
                foreach ($node->stmts as $stmt) {
                    $stmt->setAttribute('sessionStartGuarded', true);
                }
            }

            return null;
        }

        if ($node->getAttribute('sessionStartGuarded') === true) {
            return null;
        }

        $call = $node->expr instanceof ErrorSuppress ? $node->expr->expr : $node->expr;
        if (! $call instanceof FuncCall || $call->isFirstClassCallable() || ! $this->isName($call, 'session_start')) {
            return null;
        }

        $condition = new Identical(
            new FuncCall(new Name('session_status')),
            new ConstFetch(new Name('PHP_SESSION_NONE')),
        );

        return new If_($condition, ['stmts' => [$node]]);
    }

    /**
     * An if whose condition calls session_status() or session_id(), as the
     * guards this rule writes and the ones written by hand do.
     */
    private function checksSessionStatus(If_ $node): bool
    {
        $found = false;
        $this->traverseNodesWithCallable($node->cond, function (Node $inner) use (&$found): null {
            if ($inner instanceof FuncCall && $this->isNames($inner, ['session_status', 'session_id'])) {
                $found = true;
            }

            return null;
        });

        return $found;
    }
}
