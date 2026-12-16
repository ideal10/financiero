<?php

declare(strict_types=1);

namespace App\Console\Rector\PhpSpreadsheet;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\Minus;
use PhpParser\Node\Expr\BinaryOp\Plus;
use PhpParser\Node\Scalar\Int_;

/**
 * Converts a PHPExcel column index (0 = A) into a PhpSpreadsheet one (1 = A).
 */
final class ColumnIndex
{
    /**
     * Folds the +1 into the expression where it can, so `0` becomes `1` and
     * `$col - 1` becomes `$col`, instead of `0 + 1` and `$col - 1 + 1`.
     */
    public static function toOneBased(Expr $zeroBased): Expr
    {
        if ($zeroBased instanceof Int_) {
            return new Int_($zeroBased->value + 1);
        }

        if ($zeroBased instanceof Minus && $zeroBased->right instanceof Int_) {
            $offset = $zeroBased->right->value - 1;

            return $offset === 0
                ? $zeroBased->left
                : new Minus($zeroBased->left, new Int_($offset));
        }

        if ($zeroBased instanceof Plus && $zeroBased->right instanceof Int_) {
            return new Plus($zeroBased->left, new Int_($zeroBased->right->value + 1));
        }

        return new Plus(Operand::forAddition($zeroBased), new Int_(1));
    }
}
