<?php

declare(strict_types=1);

namespace App\Console\Rector\PhpSpreadsheet;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name\FullyQualified;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Spells out the data type PHPExcel's setCellValueExplicit() defaulted to.
 *
 * PHPExcel's third parameter defaulted to TYPE_STRING, so legacy code often
 * calls setCellValueExplicit('A1', $value) to keep leading zeros; in
 * PhpSpreadsheet the data type is required.
 *
 * Runs after ColumnAndRowToCoordinateArrayRector, which turns
 * setCellValueExplicitByColumnAndRow($c, $r, $v) into the same two-argument
 * call.
 */
final class ExplicitStringDataTypeRector extends AbstractRector
{
    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition("Pass TYPE_STRING to setCellValueExplicit() calls relying on PHPExcel's default", [
            new CodeSample(
                "\$sheet->setCellValueExplicit('A1', \$row['codigo']);",
                "\$sheet->setCellValueExplicit('A1', \$row['codigo'], \\PhpOffice\\PhpSpreadsheet\\Cell\\DataType::TYPE_STRING);",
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
        if ($node->isFirstClassCallable() || ! $this->isName($node->name, 'setCellValueExplicit')) {
            return null;
        }

        $args = $node->getArgs();
        if (count($args) !== 2 || $args[1]->unpack || $args[1]->name !== null) {
            return null;
        }

        $node->args[] = new Arg(new ClassConstFetch(
            new FullyQualified('PhpOffice\PhpSpreadsheet\Cell\DataType'),
            new Identifier('TYPE_STRING'),
        ));

        return $node;
    }
}
