<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * El PDF del buscador de modificaciones, en hojas horizontales (ver
 * ListingPdf), con las mismas filas, columnas y totales del Excel. Nuevo: la
 * pantalla legacy no exportaba el listado.
 */
final readonly class BusquedaModificacionPdf
{
    public const string FILE_NAME = 'modificaciones_presupuestales.pdf';

    public function __construct(
        private Issuer $issuer,
        private ListadoModificaciones $list,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $money = static fn (?float $value): string => $value === null ? '' : number_format($value, 2);
        $rows = array_map(function (FilaModificacion $fila) use ($money): array {
            $cells = ListadoModificaciones::cells($fila);
            $cells[2] = $fila->acto->fechaFormato();
            foreach (range(ListadoModificaciones::FIRST_VALUE, ListadoModificaciones::FIRST_VALUE + 2) as $i) {
                $cells[$i] = $money($cells[$i] === null ? null : (float) $cells[$i]);
            }

            return ['cells' => array_map('strval', $cells), 'kind' => ListadoModificaciones::anulada($fila) ? 'muted' : ''];
        }, $this->list->filas);

        $columns = array_map(fn (array $column): array => array_filter([
            'label' => $column['title'], 'align' => $column['align'], 'width' => $column['width'] > 0 ? $column['width'] : null,
        ], fn ($value): bool => $value !== null), ListadoModificaciones::COLUMNS);

        $filters = $this->list->filters;

        return new ListingPdf(
            $this->issuer,
            'Modificaciones presupuestales',
            array_filter([
                'Vigencia' => $filters->vigencia,
                'Modificación' => $filters->tipo?->nombre() ?? 'Todas',
                'Filas' => (string) count($this->list->filas),
            ]),
            array_values($columns),
            $rows,
            ['label' => 'TOTAL (sin anulados)', 'values' => [...array_map($money, array_values($this->list->totals())), '']],
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
        );
    }
}
