<?php

declare(strict_types=1);

namespace App\Console\Rector\PhpSpreadsheet;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Replaces PHPExcel's *ByColumnAndRow() worksheet methods, removed in
 * PhpSpreadsheet 2, with the coordinate-array form of the plain method:
 * setCellValueByColumnAndRow(0, 5, $v) → setCellValue([1, 5], $v).
 *
 * PHPExcel numbered columns from 0, PhpSpreadsheet from 1, so every column
 * argument is shifted by one (see ColumnIndex).
 *
 * A call is left alone, for review by hand, when its arguments do not map
 * one to one: the $returnCell/$createIfNotExists flags PhpSpreadsheet
 * dropped, or a setter relying on PHPExcel's default value. A missing data
 * type is added by ExplicitStringDataTypeRector.
 */
final class ColumnAndRowToCoordinateArrayRector extends AbstractRector
{
    /**
     * Old name => [new name, coordinate arguments (2 = cell, 4 = range),
     * required and allowed number of arguments after the coordinates].
     *
     * @var array<string, array{string, int, int, int}>
     */
    private const array METHODS = [
        'setCellValueByColumnAndRow' => ['setCellValue', 2, 1, 1],
        'setCellValueExplicitByColumnAndRow' => ['setCellValueExplicit', 2, 1, 2],
        'getCellByColumnAndRow' => ['getCell', 2, 0, 0],
        'getStyleByColumnAndRow' => ['getStyle', 4, 0, 0],
        'mergeCellsByColumnAndRow' => ['mergeCells', 4, 0, 0],
        'unmergeCellsByColumnAndRow' => ['unmergeCells', 4, 0, 0],
        'getCommentByColumnAndRow' => ['getComment', 2, 0, 0],
        'cellExistsByColumnAndRow' => ['cellExists', 2, 0, 0],
    ];

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Replace PHPExcel *ByColumnAndRow() calls with 1-based coordinate arrays', [
            new CodeSample(
                '$sheet->setCellValueByColumnAndRow(0, $row, $v); $sheet->mergeCellsByColumnAndRow($c, 1, $c + 3, 1);',
                '$sheet->setCellValue([1, $row], $v); $sheet->mergeCells([$c + 1, 1, $c + 4, 1]);',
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
        if (! $node->name instanceof Identifier || $node->isFirstClassCallable()) {
            return null;
        }

        $method = self::METHODS[$node->name->toString()] ?? null;
        if ($method === null) {
            return null;
        }
        [$newName, $coordinateCount, $minRest, $maxRest] = $method;

        $args = $node->getArgs();
        foreach ($args as $arg) {
            if ($arg->unpack || $arg->name !== null) {
                return null;
            }
        }

        // getStyle/mergeCells: the range end is optional; without it the call
        // addresses a single cell.
        $given = $coordinateCount === 4 && count($args) === 2 ? 2 : $coordinateCount;
        if (count($args) < $given) {
            return null;
        }

        $rest = array_slice($args, $given);
        if (count($rest) < $minRest || count($rest) > $maxRest) {
            return null;
        }

        $coordinates = [];
        foreach (array_slice($args, 0, $given) as $position => $arg) {
            $value = $position % 2 === 0 ? ColumnIndex::toOneBased($arg->value) : $arg->value;
            $coordinates[] = new ArrayItem($value);
        }

        $node->name = new Identifier($newName);
        $node->args = [new Arg(new Array_($coordinates, ['kind' => Array_::KIND_SHORT])), ...$rest];

        return $node;
    }
}
