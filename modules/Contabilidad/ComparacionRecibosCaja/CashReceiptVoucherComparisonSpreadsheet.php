<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionRecibosCaja;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Comparar recibo de ingreso and recaudo servicios públicos -
 * contabilidad reports, in the interface palette (see ListingSpreadsheet): one
 * row per receipt with the screen's columns, the status of the receipt and of
 * its voucher (S or N) and the report status (Diferencias, Anulado or Estado
 * distinto), and the totals of the receipt value, the voucher debit and the
 * difference, as the screen prints them.
 *
 *     (new CashReceiptVoucherComparisonSpreadsheet($issuer, CashReceiptVoucherSource::CashReceipt, '2026-01-01', '2026-03-31', $entries, '12/12/2026 10:30', Branding::logoPath()))->download();
 */
final readonly class CashReceiptVoucherComparisonSpreadsheet
{
    /**
     * The name of the downloaded file.
     */
    public static function fileName(CashReceiptVoucherSource $source): string
    {
        return match ($source) {
            CashReceiptVoucherSource::CashReceipt => 'comparar_recibos_caja.xlsx',
            CashReceiptVoucherSource::PublicServiceReceipt => 'comparar_recaudo_servicios_publicos.xlsx',
        };
    }

    /**
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     * @param  list<CashReceiptVoucherComparisonEntry>  $entries
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private CashReceiptVoucherSource $source,
        private string $dateFrom,
        private string $dateTo,
        private array $entries,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $rows = array_map(fn (CashReceiptVoucherComparisonEntry $entry): array => ListingSpreadsheet::row([
            $entry->documentId,
            $entry->concept,
            $entry->treasuryStatus,
            $entry->voucherStatus(),
            $entry->treasuryAmount,
            $entry->voucherAmount,
            $entry->difference,
            $entry->status->label(),
        ]), $this->entries);

        return (new ListingSpreadsheet(
            $this->issuer,
            $this->source->title(),
            'Del '.self::displayDate($this->dateFrom).' al '.self::displayDate($this->dateTo),
            $this->columns(),
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [
                4 => array_sum(array_map(fn (CashReceiptVoucherComparisonEntry $entry): float => $entry->treasuryAmount, $this->entries)),
                5 => array_sum(array_map(fn (CashReceiptVoucherComparisonEntry $entry): float => $entry->voucherAmount, $this->entries)),
                6 => array_sum(array_map(fn (CashReceiptVoucherComparisonEntry $entry): float => $entry->difference, $this->entries)),
            ]],
            logoPath: $this->logoPath,
            sheetName: 'Recibos - contabilidad',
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
            ['title' => 'Id recaudo', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Concepto', 'width' => 50],
            ['title' => 'Tesorería: estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Contabilidad: estado', 'width' => 13, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Tesorería: valor total', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Contabilidad: valor total', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Diferencia', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 18],
        ];
    }

    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}
