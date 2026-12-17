<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionRetenciones;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Comparar retenciones - contabilidad reports, in the
 * interface palette (see ListingSpreadsheet): one row per order (or
 * disbursement) with the screen's columns and its status (Diferencias,
 * Reversado or SSF), and the totals of the four amount columns. The amounts
 * are the ones the screen shows, in whole pesos.
 *
 *     (new ComparacionRetencionesSpreadsheet($issuer, ComparacionRetencionesMode::Payable, '2026-01-01', '2026-03-31', $entries, '12/12/2026 10:30', Branding::logoPath()))->download();
 */
final readonly class ComparacionRetencionesSpreadsheet
{
    /**
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     * @param  list<ComparacionRetencionesEntry>  $entries
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private ComparacionRetencionesMode $mode,
        private string $dateFrom,
        private string $dateTo,
        private array $entries,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $hasPaymentMethod = $this->mode->hasPaymentMethod();

        $rows = array_map(fn (ComparacionRetencionesEntry $entry): array => ListingSpreadsheet::row(array_merge(
            [$entry->documentId, $entry->date],
            $hasPaymentMethod ? [$entry->paymentMethod] : [],
            [
                $entry->concept,
                ComparacionRetencionesEntry::shown($entry->treasuryTotal),
                ComparacionRetencionesEntry::shown($entry->voucherTotal),
                ComparacionRetencionesEntry::shown($entry->treasuryWithholdings),
                ComparacionRetencionesEntry::shown($entry->voucherWithholdings),
                $entry->status->label(),
            ],
        )), $this->entries);

        $firstAmount = $hasPaymentMethod ? 4 : 3;
        $totals = [];
        foreach ([
            fn (ComparacionRetencionesEntry $entry): float => $entry->treasuryTotal,
            fn (ComparacionRetencionesEntry $entry): float => $entry->voucherTotal,
            fn (ComparacionRetencionesEntry $entry): float => $entry->treasuryWithholdings,
            fn (ComparacionRetencionesEntry $entry): float => $entry->voucherWithholdings,
        ] as $offset => $amount) {
            $totals[$firstAmount + $offset] = array_sum(array_map(fn (ComparacionRetencionesEntry $entry): float => ComparacionRetencionesEntry::shown($amount($entry)), $this->entries));
        }

        return (new ListingSpreadsheet(
            $this->issuer,
            $this->mode->title(),
            'Del '.self::displayDate($this->dateFrom).' al '.self::displayDate($this->dateTo),
            $this->columns($hasPaymentMethod),
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => $totals],
            logoPath: $this->logoPath,
            sheetName: 'Retenciones - contabilidad',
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
        header('Content-Disposition: attachment;filename="'.$this->mode->fileName().'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        exit;
    }

    /**
     * @return list<array{title: string, width: int, type?: string}>
     */
    private function columns(bool $hasPaymentMethod): array
    {
        return array_merge(
            [
                ['title' => $this->mode->documentLabel(), 'width' => 14, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Fecha', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
            ],
            $hasPaymentMethod ? [['title' => 'Medio de pago', 'width' => 13, 'type' => ListingSpreadsheet::CODE]] : [],
            [
                ['title' => 'Concepto', 'width' => 50],
                ['title' => 'Tesorería: valor total', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Contabilidad: valor total', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Tesorería: retenciones', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Contabilidad: retenciones', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Estado', 'width' => 14],
            ],
        );
    }

    private static function displayDate(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1 ? "{$parts[3]}/{$parts[2]}/{$parts[1]}" : $date;
    }
}
