<?php

declare(strict_types=1);

namespace Modules\Contabilidad\VariacionesRelativas;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Variaciones relativas report, in the interface palette
 * (see ListingSpreadsheet), with what the screen shows: the entity, the
 * fiscal year and the period on top, then one row per account with both
 * balances, the variation and the percentage (blank when the previous
 * balance is zero), the Mayor accounts in bold, and the totals of the
 * detail accounts at the bottom. The legacy Excel computed the variation
 * the other way round (previous minus current, over the current balance).
 *
 *     $spreadsheet = (new VariacionesRelativasSpreadsheet($issuer, $criteria, $result, '12/12/2026 10:30', Branding::logoPath()))->build();
 */
final readonly class VariacionesRelativasSpreadsheet
{
    public const string FILE_NAME = 'variaciones_relativas.xlsx';

    private const array COLUMNS = [
        ['title' => 'Código', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Cuenta', 'width' => 46],
        ['title' => 'Saldo final vigencia anterior', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Saldo final vigencia actual', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Variación relativa', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Variación porcentual', 'width' => 14, 'type' => ListingSpreadsheet::PERCENT],
    ];

    /**
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private VariacionesRelativasCriteria $criteria,
        private VariacionesRelativasResult $result,
        private string $generatedAt = '',
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $rows = array_map(
            fn (VariacionesRelativasLine $line): array => ListingSpreadsheet::row(
                [
                    $line->account,
                    $line->name,
                    $line->previousBalance,
                    $line->currentBalance,
                    $line->relativeVariation,
                    $line->percentVariation === null ? null : $line->percentVariation / 100,
                ],
                $line->isDetail ? '' : ListingSpreadsheet::BOLD,
            ),
            $this->result->lines,
        );

        return (new ListingSpreadsheet(
            $this->issuer,
            'Variaciones relativas',
            $this->subtitle(),
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTALES', 'values' => [2 => $this->result->previousTotal, 3 => $this->result->currentTotal]],
            logoPath: $this->logoPath,
            sheetName: 'Variaciones relativas',
            subject: 'Contabilidad',
        ))->build();
    }

    /**
     * The fiscal years compared and the period, e.g. "Vigencia 2026 frente a
     * 2025   ·   Periodo Abr-Jun (01/04/2026 a 30/06/2026)".
     */
    public function subtitle(): string
    {
        $date = fn (string $value): string => implode('/', array_reverse(explode('-', $value)));

        return "Vigencia {$this->criteria->fiscalYear} frente a ".($this->criteria->fiscalYear - 1)
            .'   ·   Periodo '.$this->criteria->period->name
            .' ('.$date($this->criteria->dateFrom()).' a '.$date($this->criteria->dateTo()).')';
    }
}
