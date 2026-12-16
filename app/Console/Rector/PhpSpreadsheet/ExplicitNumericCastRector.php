<?php

declare(strict_types=1);

namespace App\Console\Rector\PhpSpreadsheet;

use PhpParser\Node;
use PhpParser\Node\Expr\Cast\Double;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Scalar\Float_;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Keeps PHPExcel's behavior for cells written with an explicit numeric type.
 *
 * PHPExcel stored (float) $value, so '' became 0 and '1.234,56' became 1.234.
 * PhpSpreadsheet throws 'Invalid numeric value for datatype Numeric' for any
 * non-numeric string, which would abort the whole export on the first empty
 * database value. Casting the value at the call site keeps the old output.
 */
final class ExplicitNumericCastRector extends AbstractRector
{
    /**
     * Method => position of the value argument (the data type follows it).
     *
     * @var array<string, int>
     */
    private const array METHODS = [
        'setCellValueExplicit' => 1,
        'setCellValueExplicitByColumnAndRow' => 2,
        'setValueExplicit' => 0,
    ];

    private const array DATA_TYPE_CLASSES = [
        'PHPExcel_Cell_DataType',
        'PhpOffice\PhpSpreadsheet\Cell\DataType',
    ];

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Cast values written with an explicit numeric data type to float, as PHPExcel did', [
            new CodeSample(
                "\$sheet->setCellValueExplicit('A1', \$row['valor'], PHPExcel_Cell_DataType::TYPE_NUMERIC);",
                "\$sheet->setCellValueExplicit('A1', (float) \$row['valor'], PHPExcel_Cell_DataType::TYPE_NUMERIC);",
            ),
        ]);
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [MethodCall::class];
    }

    /**
     * @param  MethodCall  $node
     */
    public function refactor(Node $node): ?Node
    {
        if ($node->isFirstClassCallable()) {
            return null;
        }

        $position = null;
        foreach (self::METHODS as $method => $valuePosition) {
            if ($this->isName($node->name, $method)) {
                $position = $valuePosition;
                break;
            }
        }

        $args = $node->getArgs();
        if ($position === null || ! isset($args[$position], $args[$position + 1])) {
            return null;
        }

        $type = $args[$position + 1]->value;
        $isNumericType = ($type instanceof ClassConstFetch
                && $this->isNames($type->class, self::DATA_TYPE_CLASSES)
                && $this->isName($type->name, 'TYPE_NUMERIC'))
            || ($type instanceof String_ && $type->value === 'n');
        if (! $isNumericType) {
            return null;
        }

        $value = $args[$position]->value;
        if ($value instanceof Double || $value instanceof Int_ || $value instanceof Float_) {
            return null;
        }

        $args[$position]->value = new Double(Operand::forCast($value), ['kind' => Double::KIND_FLOAT]);

        return $node;
    }
}
