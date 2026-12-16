<?php

declare(strict_types=1);

namespace App\Console\Rector\PhpSpreadsheet;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar\String_;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Migrates the PHPExcel static calls whose arguments, and not only the class
 * name, changed in PhpSpreadsheet:
 *
 * - IOFactory::createWriter()/createReader() take the new format names
 *   ('Excel2007' → 'Xlsx', 'Excel5' → 'Xls', ...);
 * - the column helpers moved from PHPExcel_Cell to Cell\Coordinate, and
 *   stringFromColumnIndex() now counts columns from 1 instead of 0.
 *
 * Both the PHPExcel and the PhpSpreadsheet class names are matched, so the
 * rule works whether or not RenameClassRector has already run on the call.
 */
final class StaticCallsRector extends AbstractRector
{
    private const string COORDINATE = 'PhpOffice\PhpSpreadsheet\Cell\Coordinate';

    /**
     * @var array<string, string>
     */
    private const array FORMATS = [
        'Excel2007' => 'Xlsx',
        'Excel5' => 'Xls',
        'Excel2003XML' => 'Xml',
        'OOCalc' => 'Ods',
        'SYLK' => 'Slk',
        'Gnumeric' => 'Gnumeric',
        'CSV' => 'Csv',
        'HTML' => 'Html',
        'PDF' => 'Pdf',
    ];

    /**
     * PHPExcel_Cell static helpers that kept their name and meaning in
     * Cell\Coordinate; stringFromColumnIndex() is handled separately.
     */
    private const array COORDINATE_METHODS = [
        'columnIndexFromString', 'coordinateFromString', 'absoluteReference',
        'absoluteCoordinate', 'splitRange', 'buildRange', 'rangeBoundaries',
        'rangeDimension', 'getRangeBoundaries', 'extractAllCellReferencesInRange',
    ];

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Migrate PHPExcel static calls whose arguments changed in PhpSpreadsheet', [
            new CodeSample(
                "PHPExcel_IOFactory::createWriter(\$x, 'Excel2007'); PHPExcel_Cell::stringFromColumnIndex(\$i);",
                "PHPExcel_IOFactory::createWriter(\$x, 'Xlsx'); \\PhpOffice\\PhpSpreadsheet\\Cell\\Coordinate::stringFromColumnIndex(\$i + 1);",
            ),
        ]);
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [StaticCall::class];
    }

    /**
     * @param  StaticCall  $node
     */
    public function refactor(Node $node): ?Node
    {
        if ($node->isFirstClassCallable()) {
            return null;
        }

        if ($this->isNames($node->class, ['PHPExcel_IOFactory', 'PhpOffice\PhpSpreadsheet\IOFactory'])) {
            return $this->renameFormat($node);
        }

        if (! $this->isName($node->class, 'PHPExcel_Cell')) {
            return null;
        }

        if ($this->isName($node->name, 'stringFromColumnIndex')) {
            $args = $node->getArgs();
            if (count($args) !== 1 || $args[0]->unpack || $args[0]->name !== null) {
                return null;
            }
            $node->args = [new Arg(ColumnIndex::toOneBased($args[0]->value))];
        } elseif (! $this->isNames($node->name, self::COORDINATE_METHODS)) {
            return null;
        }

        $node->class = new FullyQualified(self::COORDINATE);

        return $node;
    }

    private function renameFormat(StaticCall $node): ?StaticCall
    {
        $position = match (true) {
            $this->isName($node->name, 'createWriter') => 1,
            $this->isName($node->name, 'createReader') => 0,
            default => null,
        };

        $arg = $position === null ? null : ($node->getArgs()[$position] ?? null);
        if (! $arg?->value instanceof String_) {
            return null;
        }

        $format = self::FORMATS[$arg->value->value] ?? null;
        if ($format === null || $format === $arg->value->value) {
            return null;
        }

        $arg->value = new String_($format, ['kind' => String_::KIND_SINGLE_QUOTED]);

        return $node;
    }
}
