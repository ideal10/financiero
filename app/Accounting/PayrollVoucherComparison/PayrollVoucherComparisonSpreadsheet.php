<?php

declare(strict_types=1);

namespace App\Accounting\PayrollVoucherComparison;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Comparar liquidación de nómina and egreso de nómina -
 * contabilidad reports, in the interface palette (see ListingSpreadsheet): one
 * row per document with the screen's columns and its status (Diferencias or
 * Sin causación contable), and the totals of the document's value, the bank
 * value and the difference, as the screen prints them.
 *
 *     (new PayrollVoucherComparisonSpreadsheet($issuer, PayrollVoucherSource::PayrollSettlement2026, '2026-01-01', '2026-03-31', $entries, '12/12/2026 10:30', Branding::logoPath()))->download();
 */
final readonly class PayrollVoucherComparisonSpreadsheet
{
    /**
     * The name of the downloaded file.
     */
    public static function fileName(PayrollVoucherSource $source): string
    {
        return match ($source) {
            PayrollVoucherSource::PayrollSettlement => 'comparar_liquidacion_nomina_hasta_2025.xlsx',
            PayrollVoucherSource::PayrollSettlement2026 => 'comparar_liquidacion_nomina_2026.xlsx',
            PayrollVoucherSource::PayrollDisbursement2026 => 'comparar_egreso_nomina_2026.xlsx',
        };
    }

    /**
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     * @param  list<PayrollVoucherComparisonEntry>  $entries
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private PayrollVoucherSource $source,
        private string $dateFrom,
        private string $dateTo,
        private array $entries,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $rows = array_map(fn (PayrollVoucherComparisonEntry $entry): array => ListingSpreadsheet::row([
            $entry->documentLabel,
            $entry->date,
            $entry->concept,
            $entry->payrollAmount,
            $entry->voucherAmount,
            $entry->difference,
            $entry->status->label(),
        ]), $this->entries);

        return (new ListingSpreadsheet(
            $this->issuer,
            $this->source->title(),
            'Del '.PayrollVoucherComparisonEntry::displayDate($this->dateFrom).' al '.PayrollVoucherComparisonEntry::displayDate($this->dateTo),
            $this->columns(),
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [
                3 => array_sum(array_map(fn (PayrollVoucherComparisonEntry $entry): float => $entry->payrollAmount, $this->entries)),
                4 => array_sum(array_map(fn (PayrollVoucherComparisonEntry $entry): float => $entry->voucherAmount, $this->entries)),
                5 => array_sum(array_map(fn (PayrollVoucherComparisonEntry $entry): float => $entry->difference, $this->entries)),
            ]],
            logoPath: $this->logoPath,
            sheetName: 'Nómina - contabilidad',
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
        header('Content-Disposition: attachment;filename="'.self::fileName($this->source).'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        exit;
    }

    /**
     * @return list<array{title: string, width: int, type?: string}>
     */
    private function columns(): array
    {
        return [
            ['title' => $this->source->idLabel(), 'width' => 22, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Fecha', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Concepto', 'width' => 60],
            ['title' => $this->source->amountLabel(), 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Valor contabilidad', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Diferencia', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 22],
        ];
    }
}
