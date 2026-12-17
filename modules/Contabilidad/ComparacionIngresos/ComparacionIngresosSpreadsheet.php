<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ComparacionIngresos;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Comparar ... - contabilidad income reports, in the
 * interface palette (see ListingSpreadsheet): one row per income document with
 * the screen's columns and its status (Diferencias, SSF or Sin causación
 * contable), and the totals of the income, the bank value and the difference,
 * as the screen prints them.
 *
 *     (new ComparacionIngresosSpreadsheet($issuer, ComparacionIngresosSource::InternalIncome, '2026-01-01', '2026-03-31', $entries, '12/12/2026 10:30', Branding::logoPath()))->download();
 */
final readonly class ComparacionIngresosSpreadsheet
{
    /**
     * The name of the downloaded file.
     */
    public static function fileName(ComparacionIngresosSource $source): string
    {
        return match ($source) {
            ComparacionIngresosSource::InternalIncome => 'comparar_ingresos_internos.xlsx',
            ComparacionIngresosSource::UnclassifiedCollection => 'comparar_recaudo_por_clasificar.xlsx',
            ComparacionIngresosSource::TransferCollection => 'comparar_recaudo_transferencias.xlsx',
            ComparacionIngresosSource::OtherCollection => 'comparar_otros_recaudos.xlsx',
            ComparacionIngresosSource::IcaWithholding => 'comparar_retenciones_ica.xlsx',
            ComparacionIngresosSource::InternalIncomeLiquidation => 'comparar_liquidacion_ingresos_internos.xlsx',
            ComparacionIngresosSource::TransferCollectionLiquidation => 'comparar_liquidacion_recaudo_transferencia.xlsx',
        };
    }

    /**
     * @param  string  $dateFrom  Y-m-d
     * @param  string  $dateTo  Y-m-d
     * @param  list<ComparacionIngresosEntry>  $entries
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private ComparacionIngresosSource $source,
        private string $dateFrom,
        private string $dateTo,
        private array $entries,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $hasPaymentMethod = $this->source->hasPaymentMethod();

        $rows = array_map(fn (ComparacionIngresosEntry $entry): array => ListingSpreadsheet::row([
            $entry->documentId,
            $entry->date,
            ...($hasPaymentMethod ? [$entry->paymentMethod] : []),
            $entry->concept,
            $entry->incomeAmount,
            $entry->voucherAmount,
            $entry->difference,
            $entry->status->label(),
        ]), $this->entries);

        $firstAmount = $hasPaymentMethod ? 4 : 3;

        return (new ListingSpreadsheet(
            $this->issuer,
            $this->source->title(),
            'Del '.ComparacionIngresosEntry::displayDate($this->dateFrom).' al '.ComparacionIngresosEntry::displayDate($this->dateTo),
            $this->columns($hasPaymentMethod),
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [
                $firstAmount => array_sum(array_map(fn (ComparacionIngresosEntry $entry): float => $entry->incomeAmount, $this->entries)),
                $firstAmount + 1 => array_sum(array_map(fn (ComparacionIngresosEntry $entry): float => $entry->voucherAmount, $this->entries)),
                $firstAmount + 2 => array_sum(array_map(fn (ComparacionIngresosEntry $entry): float => $entry->difference, $this->entries)),
            ]],
            logoPath: $this->logoPath,
            sheetName: 'Ingresos - contabilidad',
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
    private function columns(bool $hasPaymentMethod): array
    {
        return [
            ['title' => 'Id recaudo', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Fecha', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
            ...($hasPaymentMethod ? [['title' => 'Medio de pago', 'width' => 14, 'type' => ListingSpreadsheet::CODE]] : []),
            ['title' => 'Concepto', 'width' => 60],
            ['title' => 'Valor ingreso', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Valor contabilidad', 'width' => 20, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Diferencia', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 22],
        ];
    }
}
