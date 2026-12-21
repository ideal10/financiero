<?php

declare(strict_types=1);

namespace Modules\Tesoreria\RecaudoTransferencia;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the Buscar screen, the columns of teso-recaudotransferenciaexcel.php
 * (código, liquidación, concepto, fecha, contribuyente, valor, estado, medio de
 * pago) on the shared listing layout. The legacy file held only the rows of the
 * page shown; this one holds every collection the filters find, with the total
 * of the active ones. The legacy file called the annulled ones "INACTIVO"; here
 * they are "ANULADO", greyed and left out of the total.
 *
 *     $spreadsheet = (new RecaudoTransferenciaSpreadsheet($issuer, $filters, $rows, '12/12/2026 10:30'))->build();
 */
final readonly class RecaudoTransferenciaSpreadsheet
{
    public const string FILE_NAME = 'recaudos_transferencia.xlsx';

    public const string TITLE = 'Recaudo de transferencia';

    /**
     * @param  list<RecaudoTransferenciaListed>  $rows
     * @param  string  $generatedAt  when the file was made, as shown under the title
     */
    public function __construct(
        private Issuer $issuer,
        private RecaudoTransferenciaFilters $filters,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [
            ['title' => 'Código', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Liquidación', 'width' => 12, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Concepto', 'width' => 50, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Contribuyente', 'width' => 34, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Valor', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Medio de pago', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
        ];
        $rows = array_map(fn (RecaudoTransferenciaListed $row): array => ListingSpreadsheet::row(
            [
                $row->number,
                $row->settlement,
                $row->concept,
                $row->date,
                $row->thirdPartyName,
                $row->value,
                $row->isActive() ? 'ACTIVO' : 'ANULADO',
                $row->withoutFinancing ? 'SSF' : 'CSF',
            ],
            $row->isActive() ? '' : ListingSpreadsheet::MUTED,
        ), $this->rows);
        $active = array_filter($this->rows, fn (RecaudoTransferenciaListed $row): bool => $row->isActive());
        $count = count($this->rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            self::TITLE,
            $this->filters->label(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: [
                'label' => $count === 1 ? 'TOTAL 1 RECAUDO (ACTIVOS)' : "TOTAL {$count} RECAUDOS (ACTIVOS)",
                'values' => [5 => array_sum(array_map(fn (RecaudoTransferenciaListed $row): float => $row->value, $active))],
            ],
            logoPath: $this->logoPath,
            sheetName: 'Recaudo transferencia',
            subject: 'Tesorería',
        ))->build();
    }
}
