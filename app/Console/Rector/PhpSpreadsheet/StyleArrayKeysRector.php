<?php

declare(strict_types=1);

namespace App\Console\Rector\PhpSpreadsheet;

use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Scalar\String_;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Renames the PHPExcel style-array keys that PhpSpreadsheet spells
 * differently: 'allborders' → 'allBorders', a border's 'style' →
 * 'borderStyle', a fill's 'type' → 'fillType', and so on.
 *
 * PhpSpreadsheet's applyFromArray() ignores keys it does not know, so an
 * unmigrated key does not fail: the border, fill or wrap silently disappears
 * from the exported file.
 *
 * Generic keys ('style', 'type', 'code', ...) are renamed only where the
 * array is known to be a style section: the value of a 'borders', 'fill',
 * 'alignment', 'numberformat' or 'font' key, or an item whose value is a
 * Border/Fill constant. Unambiguous keys ('allborders', 'startcolor', ...)
 * are renamed wherever they appear.
 */
final class StyleArrayKeysRector extends AbstractRector
{
    /**
     * Keys only PHPExcel style arrays use.
     *
     * @var array<string, string>
     */
    private const array ANYWHERE = [
        'allborders' => 'allBorders',
        'diagonaldirection' => 'diagonalDirection',
        'startcolor' => 'startColor',
        'endcolor' => 'endColor',
        'numberformat' => 'numberFormat',
        'shrinktofit' => 'shrinkToFit',
    ];

    /**
     * Section key (as PHPExcel spelled it) => renames inside that section.
     *
     * @var array<string, array<string, string>>
     */
    private const array SECTIONS = [
        'fill' => ['type' => 'fillType'],
        'alignment' => ['wrap' => 'wrapText', 'rotation' => 'textRotation'],
        'numberformat' => ['code' => 'formatCode'],
        'numberFormat' => ['code' => 'formatCode'],
        'font' => ['superScript' => 'superscript', 'subScript' => 'subscript'],
    ];

    private const array BORDER_SIDES = [
        'allborders', 'allBorders', 'outline', 'inside', 'vertical', 'horizontal',
        'left', 'right', 'top', 'bottom', 'diagonal',
    ];

    /**
     * Item value class => renamed key, for sections passed without their
     * wrapper key, e.g. getFill()->applyFromArray(['type' => Fill::FILL_SOLID]).
     *
     * @var array<string, array{string, string}>
     */
    private const array BY_CONSTANT_CLASS = [
        'PHPExcel_Style_Border' => ['style', 'borderStyle'],
        'PhpOffice\PhpSpreadsheet\Style\Border' => ['style', 'borderStyle'],
        'PHPExcel_Style_Fill' => ['type', 'fillType'],
        'PhpOffice\PhpSpreadsheet\Style\Fill' => ['type', 'fillType'],
    ];

    private bool $hasChanged = false;

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Rename PHPExcel style-array keys to their PhpSpreadsheet spelling', [
            new CodeSample(
                "['borders' => ['allborders' => ['style' => PHPExcel_Style_Border::BORDER_THIN]], 'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID]]",
                "['borders' => ['allBorders' => ['borderStyle' => PHPExcel_Style_Border::BORDER_THIN]], 'fill' => ['fillType' => PHPExcel_Style_Fill::FILL_SOLID]]",
            ),
        ]);
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [Array_::class];
    }

    /**
     * @param  Array_  $node
     */
    public function refactor(Node $node): ?Node
    {
        $this->hasChanged = false;

        foreach ($node->items as $item) {
            $key = $this->keyOf($item);
            if ($key === null) {
                continue;
            }

            $this->renameByConstantClass($item, $key);

            if ($item->value instanceof Array_) {
                if ($key === 'borders') {
                    $this->renameBorderSides($item->value);
                } elseif (isset(self::SECTIONS[$key])) {
                    $this->renameKeys($item->value, self::SECTIONS[$key]);
                }
            }

            if (isset(self::ANYWHERE[$key])) {
                $this->rename($item, self::ANYWHERE[$key]);
            }
        }

        return $this->hasChanged ? $node : null;
    }

    private function renameBorderSides(Array_ $borders): void
    {
        foreach ($borders->items as $side) {
            if (in_array($this->keyOf($side), self::BORDER_SIDES, true) && $side->value instanceof Array_) {
                $this->renameKeys($side->value, ['style' => 'borderStyle']);
            }
        }
    }

    private function renameByConstantClass(ArrayItem $item, string $key): void
    {
        if (! $item->value instanceof ClassConstFetch) {
            return;
        }

        foreach (self::BY_CONSTANT_CLASS as $class => [$oldKey, $newKey]) {
            if ($key === $oldKey && $this->isName($item->value->class, $class)) {
                $this->rename($item, $newKey);

                return;
            }
        }
    }

    /**
     * @param  array<string, string>  $renames
     */
    private function renameKeys(Array_ $array, array $renames): void
    {
        foreach ($array->items as $item) {
            $key = $this->keyOf($item);
            if ($key !== null && isset($renames[$key])) {
                $this->rename($item, $renames[$key]);
            }
        }
    }

    private function rename(ArrayItem $item, string $newKey): void
    {
        $item->key = new String_($newKey, ['kind' => String_::KIND_SINGLE_QUOTED]);
        $this->hasChanged = true;
    }

    private function keyOf(?ArrayItem $item): ?string
    {
        return $item?->key instanceof String_ ? $item->key->value : null;
    }
}
