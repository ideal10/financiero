<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel del buscador de modificaciones (ver ListingSpreadsheet): todas
 * las filas que encuentran los filtros, los anulados en gris y los totales.
 * Nuevo: la pantalla legacy no exportaba el listado.
 */
final readonly class BusquedaModificacionSpreadsheet
{
    public const string FILE_NAME = 'modificaciones_presupuestales.xlsx';

    private const array WIDTHS = [7, 9, 12, 60, 14, 18, 18, 18, 11];

    public function __construct(
        private Issuer $issuer,
        private ListadoModificaciones $list,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columns = [];
        foreach (ListadoModificaciones::COLUMNS as $i => $column) {
            $columns[] = ['title' => $column['title'], 'width' => self::WIDTHS[$i], 'type' => match ($column['kind']) {
                'code' => ListingSpreadsheet::CODE,
                'date' => ListingSpreadsheet::DATE,
                'amount' => ListingSpreadsheet::AMOUNT,
                default => ListingSpreadsheet::TEXT,
            }];
        }
        $rows = array_map(
            fn (FilaModificacion $fila): array => ListingSpreadsheet::row(ListadoModificaciones::cells($fila), ListadoModificaciones::anulada($fila) ? ListingSpreadsheet::MUTED : ''),
            $this->list->filas,
        );
        $first = ListadoModificaciones::FIRST_VALUE;

        return (new ListingSpreadsheet(
            $this->issuer,
            'Modificaciones presupuestales',
            $this->list->subtitle(),
            $columns,
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => array_combine(range($first, $first + 2), array_values($this->list->totals()))],
            notes: $this->list->notes(),
            logoPath: $this->logoPath,
            sheetName: 'Modificaciones',
            subject: 'Presupuesto',
        ))->build();
    }
}
