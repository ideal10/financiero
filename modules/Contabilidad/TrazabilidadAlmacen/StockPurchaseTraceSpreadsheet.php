<?php

declare(strict_types=1);

namespace Modules\Contabilidad\TrazabilidadAlmacen;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of Trazabilidad documentos radicados stock de almacén, in the
 * interface palette (see ListingSpreadsheet), laid out like the screen: each
 * filing on its first row, its payment orders and warehouse entries side by
 * side on the rows below it, and a TOTAL row for both lists (repeated as the
 * screen repeats them, see StockPurchaseTrace::$repetitions). The bottom row
 * totals the filings' value.
 *
 *     (new StockPurchaseTraceSpreadsheet($issuer, $criteria, $traces, '12/12/2026 10:30', Branding::logoPath()))->download();
 */
final readonly class StockPurchaseTraceSpreadsheet
{
    /**
     * @param  list<StockPurchaseTrace>  $traces
     * @param  string  $generatedAt  when the file was made, as shown under the title
     * @param  string  $logoPath  the entity logo, left out when the file does not exist
     */
    public function __construct(
        private Issuer $issuer,
        private WarehouseTraceabilityCriteria $criteria,
        private array $traces,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $rows = [];
        foreach ($this->traces as $trace) {
            $filing = [$trace->filingId, $trace->date, $trace->budgetCommitment, $trace->amount];
            $lines = max(count($trace->paymentOrders), count($trace->warehouseEntries));
            for ($repetition = 0; $repetition < $trace->repetitions; $repetition++) {
                for ($line = 0; $line < $lines; $line++) {
                    $rows[] = ListingSpreadsheet::row([
                        ...$filing,
                        ...self::document($trace->paymentOrders[$line] ?? null),
                        ...self::document($trace->warehouseEntries[$line] ?? null),
                    ]);
                    $filing = [null, null, null, null];
                }
                $rows[] = ListingSpreadsheet::row([...$filing, 'TOTAL', null, $trace->paymentOrdersTotal, 'TOTAL', null, $trace->warehouseEntriesTotal], ListingSpreadsheet::SUBTOTAL);
                $filing = [null, null, null, null];
            }
        }

        return (new ListingSpreadsheet(
            $this->issuer,
            WarehouseTraceabilityReport::StockPurchases->title(),
            'Del '.TraceFormat::date($this->criteria->dateFrom).' al '.TraceFormat::date($this->criteria->dateTo),
            [
                ['title' => 'Radicado', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Fecha', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'RP', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Valor RP', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Orden de pago', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Fecha orden', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Valor orden', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Entrada', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Fecha entrada', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'Valor entrada', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ],
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [
                3 => array_sum(array_map(fn (StockPurchaseTrace $trace): float => $trace->amount, $this->traces)),
            ]],
            logoPath: $this->logoPath,
            sheetName: 'Trazabilidad',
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
        header('Content-Disposition: attachment;filename="'.WarehouseTraceabilityReport::StockPurchases->fileName().'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        exit;
    }

    /**
     * @return array{0: ?string, 1: ?string, 2: ?float}
     */
    private static function document(?TracedDocument $document): array
    {
        return $document === null ? [null, null, null] : [$document->number, $document->date, $document->amount];
    }
}
