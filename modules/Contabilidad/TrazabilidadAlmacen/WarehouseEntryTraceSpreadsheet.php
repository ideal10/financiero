<?php

declare(strict_types=1);

namespace Modules\Contabilidad\TrazabilidadAlmacen;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of Trazabilidad entradas almacén, in the interface palette (see
 * ListingSpreadsheet), laid out like the screen: each warehouse entry on its
 * first row and the budget lines of its filings on the rows from there down.
 * The bottom row totals the entries' value.
 *
 *     (new WarehouseEntryTraceSpreadsheet($issuer, $criteria, $traces, '12/12/2026 10:30', Branding::logoPath()))->download();
 */
final readonly class WarehouseEntryTraceSpreadsheet
{
    /**
     * @param  list<WarehouseEntryTrace>  $traces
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
            $entry = [$trace->number, $trace->registerType, $trace->date, $trace->budgetCommitment, $trace->amount];
            foreach ($trace->destinations === [] ? [null] : $trace->destinations as $destination) {
                $rows[] = ListingSpreadsheet::row([
                    ...$entry,
                    $destination?->filingId,
                    $destination?->account,
                    $destination?->purchaseDestinationName,
                ]);
                $entry = [null, null, null, null, null];
            }
        }

        return (new ListingSpreadsheet(
            $this->issuer,
            WarehouseTraceabilityReport::WarehouseEntries->title(),
            'Del '.TraceFormat::date($this->criteria->dateFrom).' al '.TraceFormat::date($this->criteria->dateTo),
            [
                ['title' => 'Entrada', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Tipo entrada', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Fecha', 'width' => 11, 'type' => ListingSpreadsheet::DATE],
                ['title' => 'RP', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Valor entrada', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Radicado', 'width' => 10, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Cuenta', 'width' => 24, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Destino compra', 'width' => 30],
            ],
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [
                4 => array_sum(array_map(fn (WarehouseEntryTrace $trace): float => $trace->amount, $this->traces)),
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
        header('Content-Disposition: attachment;filename="'.WarehouseTraceabilityReport::WarehouseEntries->fileName().'"');
        header('Cache-Control: max-age=0');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        exit;
    }
}
