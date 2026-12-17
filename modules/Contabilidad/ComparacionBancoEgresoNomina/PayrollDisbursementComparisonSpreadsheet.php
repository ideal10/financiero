<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionBancoEgresoNomina;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Comparar valor banco - egreso nómina neto report, in the
 * interface palette (see ListingSpreadsheet): one row per payroll
 * disbursement with the screen's columns and its status (Diferencias,
 * Estado distinto, SSF, and Reversado for the rows the screen writes in
 * red), and the totals of the three amounts.
 *
 *     (new PayrollDisbursementComparisonSpreadsheet($issuer, '2026-01-01', '2026-03-31', $entries, '12/12/2026 10:30', Branding::logoPath()))->download();
 */
final readonly class PayrollDisbursementComparisonSpreadsheet
{
    public const string FILE_NAME = 'comparar_banco_egreso_nomina.xlsx';

    private const array COLUMNS = [
        ['title' => 'Id egreso', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Fecha', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
        ['title' => 'Medio de pago', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Concepto', 'width' => 50],
        ['title' => 'Tesorería: valor total', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Contabilidad: valor total', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Diferencia', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Estado', 'width' => 22],
    ];

    /**
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     * @param  list<PayrollDisbursementComparisonEntry>  $entries
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private string $dateFrom,
        private string $dateTo,
        private array $entries,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $rows = array_map(fn (PayrollDisbursementComparisonEntry $entry): array => ListingSpreadsheet::row([
            $entry->disbursementId,
            $entry->date,
            $entry->paymentMethod,
            $entry->concept,
            $entry->treasuryAmount,
            $entry->accountingAmount,
            $entry->difference,
            self::statusLabel($entry),
        ]), $this->entries);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Comparar valor banco - egreso nómina neto',
            'Del '.self::displayDate($this->dateFrom).' al '.self::displayDate($this->dateTo),
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [
                4 => array_sum(array_map(fn (PayrollDisbursementComparisonEntry $entry): float => $entry->treasuryAmount, $this->entries)),
                5 => array_sum(array_map(fn (PayrollDisbursementComparisonEntry $entry): float => $entry->accountingAmount, $this->entries)),
                6 => array_sum(array_map(fn (PayrollDisbursementComparisonEntry $entry): float => $entry->difference, $this->entries)),
            ]],
            logoPath: $this->logoPath,
            sheetName: 'Banco - egreso nómina',
            subject: 'Contabilidad',
        ))->build();
    }

    /**
     * Sends the Excel as a download and ends the request.
     */
    public function download(): never
    {
        $spreadsheet = $this->build();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="'.self::FILE_NAME.'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        exit;
    }

    private static function statusLabel(PayrollDisbursementComparisonEntry $entry): string
    {
        return implode(' · ', array_filter([$entry->status->label(), $entry->isReversedText ? 'Reversado' : '']));
    }

    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}
