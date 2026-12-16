<?php

declare(strict_types=1);

namespace App\Console\Rector\PhpSpreadsheet;

use PhpParser\Node\Expr;
use Rector\NodeTypeResolver\Node\AttributeKey;

/**
 * Parenthesizes an existing expression that becomes the operand of a new
 * operator, where Rector's format-preserving printer would not.
 *
 * The printer copies an unchanged subexpression verbatim and adds the
 * parentheses precedence requires for most operators, but not for these:
 * wrapping `$a == 0 ? $b : 0` in a cast printed `(float) $a == 0 ? $b : 0`,
 * which casts only `$a`, and `$p . $q` + 1 printed `$p . $q + 1`, which
 * PHP 8 reads as `$p . ($q + 1)`. The lists below were found by printing
 * each operator kind; the others already get their parentheses.
 */
final class Operand
{
    private const array MISSED_UNDER_CAST = [
        Expr\Ternary::class, Expr\Assign::class, Expr\AssignOp::class, Expr\AssignRef::class,
    ];

    private const array MISSED_UNDER_ADDITION = [
        Expr\Ternary::class, Expr\BinaryOp\Concat::class, Expr\AssignOp::class,
    ];

    public static function forCast(Expr $expr): Expr
    {
        return self::wrapIfAny($expr, self::MISSED_UNDER_CAST);
    }

    public static function forAddition(Expr $expr): Expr
    {
        return self::wrapIfAny($expr, self::MISSED_UNDER_ADDITION);
    }

    /**
     * @param  list<class-string<Expr>>  $classes
     */
    private static function wrapIfAny(Expr $expr, array $classes): Expr
    {
        foreach ($classes as $class) {
            if ($expr instanceof $class) {
                $expr->setAttribute(AttributeKey::WRAPPED_IN_PARENTHESES, true);
                break;
            }
        }

        return $expr;
    }
}
