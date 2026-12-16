<?php

declare(strict_types=1);

namespace App\Console\Rector;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\BinaryOp\Coalesce;
use PhpParser\Node\Expr\BinaryOp\Div;
use PhpParser\Node\Expr\BinaryOp\Minus;
use PhpParser\Node\Expr\BinaryOp\Mod;
use PhpParser\Node\Expr\BinaryOp\Mul;
use PhpParser\Node\Expr\BinaryOp\Pow;
use PhpParser\Node\Expr\Cast\Double;
use PhpParser\Node\Expr\Cast\Int_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\UnaryMinus;
use PhpParser\Node\Expr\UnaryPlus;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\Float_;
use PhpParser\Node\Scalar\Int_ as IntLiteral;
use Rector\NodeTypeResolver\Node\AttributeKey;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Casts the number passed to number_format() so an empty or missing value
 * formats as zero instead of throwing.
 *
 * The legacy pages pass number_format() form fields and database columns as
 * they come. PHP 8 throws a TypeError for an empty or non-numeric string
 * (an empty total posted by a form), so the whole page dies:
 *
 *   number_format($_POST['total'], 2) → number_format((float) ($_POST['total'] ?? 0), 2)
 *   number_format(obtenerValor(), 2)  → number_format((float) obtenerValor(), 2)
 *
 * Values that can be unset (variables, array elements, properties) are
 * null-coalesced to 0 first; the decimals argument is cast to int the same
 * way. Arguments that are certainly an int or float (a literal, a cast, an
 * arithmetic result, round(), ...) are left alone.
 */
final class CastNumberFormatArgumentRector extends AbstractRector
{
    /**
     * Functions that only return an int or a float.
     */
    private const NUMERIC_FUNCTIONS = [
        'round', 'floor', 'ceil', 'abs', 'intval', 'floatval', 'array_sum', 'count', 'sizeof',
        'strlen', 'sqrt', 'fmod', 'intdiv', 'array_product',
    ];

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Cast the number passed to number_format() so an empty value formats as zero', [
            new CodeSample(
                'echo number_format($_POST["total"], 2);',
                'echo number_format((float) ($_POST["total"] ?? 0), 2);',
            ),
        ]);
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [FuncCall::class];
    }

    /**
     * @param  FuncCall  $node
     */
    public function refactor(Node $node): ?Node
    {
        if ($node->isFirstClassCallable() || ! $this->isName($node, 'number_format')) {
            return null;
        }

        $args = $node->args;
        if ($args === []) {
            return null;
        }
        foreach ($args as $arg) {
            if (! $arg instanceof Arg || $arg->unpack || $arg->name !== null) {
                return null;
            }
        }

        $changed = false;
        if (! $this->isCertainlyNumeric($args[0]->value)) {
            $args[0]->value = new Double($this->coalesceToZero($args[0]->value), ['kind' => Double::KIND_FLOAT]);
            $changed = true;
        }
        if (isset($args[1]) && ! $this->isCertainlyNumeric($args[1]->value)) {
            $args[1]->value = new Int_($this->coalesceToZero($args[1]->value));
            $changed = true;
        }

        return $changed ? $node : null;
    }

    /**
     * `$value ?? 0` for a value that can be unset, the value itself otherwise.
     */
    private function coalesceToZero(Expr $value): Expr
    {
        if ($value instanceof Variable || $value instanceof ArrayDimFetch || $value instanceof PropertyFetch || $value instanceof StaticPropertyFetch) {
            return new Coalesce($value, new IntLiteral(0));
        }

        // The format-preserving printer reprints an existing ternary or
        // assignment verbatim, without the parentheses the cast needs (it adds
        // them to binary operators itself).
        if ($value instanceof Ternary || $value instanceof Assign || $value instanceof AssignOp) {
            $value->setAttribute(AttributeKey::WRAPPED_IN_PARENTHESES, true);
        }

        return $value;
    }

    private function isCertainlyNumeric(Expr $expr): bool
    {
        if ($expr instanceof IntLiteral || $expr instanceof Float_ || $expr instanceof Int_ || $expr instanceof Double) {
            return true;
        }
        if ($expr instanceof UnaryMinus || $expr instanceof UnaryPlus) {
            return $this->isCertainlyNumeric($expr->expr);
        }
        // `+` is left out: on two arrays it returns an array.
        if ($expr instanceof Minus || $expr instanceof Mul || $expr instanceof Div || $expr instanceof Mod || $expr instanceof Pow) {
            return true;
        }

        return $expr instanceof FuncCall
            && $expr->name instanceof Name
            && in_array(strtolower($expr->name->toString()), self::NUMERIC_FUNCTIONS, true);
    }
}
