<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionTesoreria;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Comparar ... - contabilidad reports, in the interface
 * palette (see ListingSpreadsheet): one row per treasury document with the
 * screen's columns and its status (Diferencias, Estado distinto, Anulado),
 * and the totals of the treasury amount, the debit, the credit and the
 * difference.
 *
 *     (new TreasuryVoucherComparisonSpreadsheet($issuer, TreasuryVoucherSource::BankTransfer, '2026-01-01', '2026-03-31', $entries, '12/12/2026 10:30', Branding::logoPath()))->download();
 */
final readonly class TreasuryVoucherComparisonSpreadsheet
{
    /**
     * The name of the downloaded file.
     */
    public static function fileName(TreasuryVoucherSource $source): string
    {
        return match ($source) {
            TreasuryVoucherSource::BankTransfer => 'comparar_traslados_bancarios.xlsx',
            TreasuryVoucherSource::ThirdPartyPayment => 'comparar_recaudo_terceros.xlsx',
            TreasuryVoucherSource::OtherDisbursement => 'comparar_otros_egresos.xlsx',
        };
    }

    /**
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     * @param  list<TreasuryVoucherComparisonEntry>  $entries
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private TreasuryVoucherSource $source,
        private string $dateFrom,
        private string $dateTo,
        private array $entries,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $isTransfer = $this->source === TreasuryVoucherSource::BankTransfer;

        $rows = array_map(fn (TreasuryVoucherComparisonEntry $entry): array => ListingSpreadsheet::row([
            $entry->treasuryStatus,
            $entry->documentId,
            $entry->date,
            $isTransfer ? $entry->direction : $entry->bankAccount,
            $isTransfer ? $entry->transferType : $entry->costCenter,
            $entry->concept,
            $entry->treasuryAmount,
            $entry->voucherStatus(),
            $entry->debit,
            $entry->credit,
            $entry->difference,
            $entry->status->label(),
        ]), $this->entries);

        return (new ListingSpreadsheet(
            $this->issuer,
            $this->source->title(),
            'Del '.TreasuryVoucherComparisonEntry::displayDate($this->dateFrom).' al '.TreasuryVoucherComparisonEntry::displayDate($this->dateTo),
            $this->columns($isTransfer),
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [
                6 => array_sum(array_map(fn (TreasuryVoucherComparisonEntry $entry): float => $entry->treasuryAmount, $this->entries)),
                8 => array_sum(array_map(fn (TreasuryVoucherComparisonEntry $entry): float => $entry->debit, $this->entries)),
                9 => array_sum(array_map(fn (TreasuryVoucherComparisonEntry $entry): float => $entry->credit, $this->entries)),
                10 => array_sum(array_map(fn (TreasuryVoucherComparisonEntry $entry): float => $entry->difference, $this->entries)),
            ]],
            logoPath: $this->logoPath,
            sheetName: 'Tesorería - contabilidad',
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
    private function columns(bool $isTransfer): array
    {
        return [
            ['title' => 'Tesorería: estado', 'width' => 11, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Código', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Fecha', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
            ['title' => $isTransfer ? 'Movimiento' : 'Cuenta', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
            ['title' => $isTransfer ? 'Tipo' : 'CC', 'width' => 8, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Descripción', 'width' => 50],
            ['title' => 'Tesorería: valor', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Contabilidad: estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Contabilidad: débito', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Contabilidad: crédito', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Diferencia', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 18],
        ];
    }
}
