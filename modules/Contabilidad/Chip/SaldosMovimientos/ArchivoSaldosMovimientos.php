<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Chip\SaldosMovimientos;

use App\LegacyNumber;
use Modules\Contabilidad\Chip\EntidadChip;
use Modules\Contabilidad\Chip\RangoChip;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The files of CGN2015_001 Saldos y movimientos, made from the saved balance:
 * the CSV and the TXT the government's CHIP reads, byte for byte as
 * cont-consolidarbalances.php wrote them, and the Excel of
 * excel-saldos-movimientos.php. Only the 6-digit accounts go in them.
 */
final readonly class ArchivoSaldosMovimientos
{
    public const string TXT_NAME = 'SALDOS_Y_MOVIMIENTOS.txt';

    public const string EXCEL_NAME = 'saldos_movimientos.xlsx';

    private const string FORM = 'CGN2015_001_SALDOS_Y_MOVIMIENTOS_CONVERGENCIA';

    /** The classes whose balances turn their sign with "Reglas CHIP". */
    private const array CREDIT_CLASSES = ['2', '3', '4', '9'];

    /**
     * @param  list<array{account: string, opening: string, debits: string, credits: string, closing: string}>  $saved  see Clasificacion::saved()
     * @param  bool  $chipRules  "Reglas CHIP (signos)"
     */
    public function __construct(private RangoChip $range, private EntidadChip $entity, private array $saved, private bool $chipRules)
    {
    }

    /** The CSV's name, with the user's as the legacy screen stored it. */
    public function csvName(string $user): string
    {
        return $user."chip-{$this->range->period->code}.csv";
    }

    public function csv(): string
    {
        return $this->text(';');
    }

    public function txt(): string
    {
        return $this->text("\t");
    }

    public function spreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['S', $this->entity->code, $this->range->period->code, (string) $this->range->year, self::FORM], null, 'A1');

        $row = 2;
        foreach ($this->rows() as ['account' => $account, 'opening' => $opening, 'debits' => $debits, 'credits' => $credits, 'closing' => $closing]) {
            /* The Excel repeats the closing balance: it has no current / not current split. */
            foreach (['D', $account, $opening, $debits, $credits, $closing, $closing] as $column => $value) {
                $sheet->setCellValue(chr(ord('A') + $column).$row, $value);
            }
            $row++;
        }

        return $spreadsheet;
    }

    private function text(string $separator): string
    {
        $content = implode($separator, ['S', $this->entity->code, $this->range->period->code, $this->range->year, self::FORM])."\r\n";
        foreach ($this->rows() as $row) {
            $closing = $row['closing'];
            $split = Clasificacion::isCurrent($row['code']) ? [$closing, '0'] : ['0', $closing];
            $content .= implode($separator, ['D', $row['account'], $row['opening'], $row['debits'], $row['credits'], $closing, ...$split])."\r\n";
        }

        return $content;
    }

    /**
     * @return list<array{code: string, account: string, opening: float, debits: float, credits: float, closing: float}>
     */
    private function rows(): array
    {
        $rows = [];
        foreach ($this->saved as $saved) {
            $code = $saved['account'];
            if (strlen($code) !== 6) {
                continue;
            }
            $opening = $saved['opening'];
            $closing = LegacyNumber::of($opening) + LegacyNumber::of($saved['debits']) - LegacyNumber::of($saved['credits']);
            if ($this->chipRules && in_array($code[0], self::CREDIT_CLASSES, true)) {
                $opening = LegacyNumber::of($opening) * -1;
                $closing *= -1;
            }
            $rows[] = [
                'code' => $code,
                'account' => $code[0].'.'.$code[1].'.'.substr($code, 2, 2).'.'.substr($code, 4, 2),
                'opening' => round(LegacyNumber::of($opening), 2),
                'debits' => round(LegacyNumber::of($saved['debits']), 2),
                'credits' => round(LegacyNumber::of($saved['credits']), 2),
                'closing' => round($closing, 2),
            ];
        }

        return $rows;
    }
}
