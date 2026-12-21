<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ActoAdministrativo;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de la búsqueda de actos administrativos, con la paleta de la
 * interfaz (ver ListingSpreadsheet): todos los actos que encuentran los
 * filtros (no solo la página en pantalla), los anulados en gris, y los
 * totales de los valores. Nuevo: las pantallas legacy no exportaban.
 */
final readonly class BusquedaActoAdministrativoSpreadsheet
{
    public const string FILE_NAME = 'actos_administrativos.xlsx';

    private const array WIDTHS = [7, 9, 9, 12, 16, 16, 60, 17, 17, 17, 17, 11];

    public function __construct(
        private Issuer $issuer,
        private ListadoActosAdministrativos $list,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [];
        foreach (ListadoActosAdministrativos::COLUMNS as $i => $column) {
            $columns[] = ['title' => $column['title'], 'width' => self::WIDTHS[$i], 'type' => match ($column['kind']) {
                'code' => ListingSpreadsheet::CODE,
                'date' => ListingSpreadsheet::DATE,
                'amount' => ListingSpreadsheet::AMOUNT,
                default => ListingSpreadsheet::TEXT,
            }];
        }
        $rows = array_map(
            fn (ActoAdministrativo $act): array => ListingSpreadsheet::row(ListadoActosAdministrativos::cells($act), $act->status === ActoAdministrativo::ANNULLED ? ListingSpreadsheet::MUTED : ''),
            $this->list->acts,
        );
        $first = ListadoActosAdministrativos::FIRST_VALUE;

        return (new ListingSpreadsheet(
            $this->issuer,
            'Actos administrativos',
            $this->list->subtitle(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => array_combine(range($first, $first + 3), array_values($this->list->totals()))],
            logoPath: $this->logoPath,
            sheetName: 'Actos',
            subject: 'Presupuesto',
        ))->build();
    }
}
