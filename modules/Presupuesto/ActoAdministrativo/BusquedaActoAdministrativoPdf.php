<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ActoAdministrativo;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * El PDF de la búsqueda de actos administrativos, en hojas horizontales
 * (ver ListingPdf): los mismos actos, columnas y totales del Excel. Nuevo:
 * las pantallas legacy no exportaban.
 */
final readonly class BusquedaActoAdministrativoPdf
{
    public const string FILE_NAME = 'actos_administrativos.pdf';

    public function __construct(
        private Issuer $issuer,
        private ListadoActosAdministrativos $list,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $money = static fn (float $value): string => number_format($value, 2);
        $dmy = static fn (string $date): string => implode('/', array_reverse(explode('-', $date)));

        $rows = array_map(function (ActoAdministrativo $act) use ($money, $dmy): array {
            $cells = ListadoActosAdministrativos::cells($act);
            $cells[3] = $dmy((string) $cells[3]);
            foreach (range(ListadoActosAdministrativos::FIRST_VALUE, ListadoActosAdministrativos::FIRST_VALUE + 3) as $i) {
                $cells[$i] = $money((float) $cells[$i]);
            }

            return ['cells' => array_map('strval', $cells), 'kind' => $act->status === ActoAdministrativo::ANNULLED ? 'muted' : ''];
        }, $this->list->acts);

        $columns = array_map(fn (array $column): array => array_filter([
            'label' => $column['title'], 'align' => $column['align'], 'width' => $column['width'] > 0 ? $column['width'] : null,
        ], fn ($value): bool => $value !== null), ListadoActosAdministrativos::COLUMNS);
        $totals = $this->list->totals();
        $filters = $this->list->filters;

        return new ListingPdf(
            $this->issuer,
            'Actos administrativos',
            ['Desde' => $dmy($filters->dateFrom), 'Hasta' => $dmy($filters->dateTo), 'Actos' => (string) count($this->list->acts)],
            array_values($columns),
            $rows,
            ['label' => 'TOTAL (sin anulados)', 'values' => [...array_map($money, array_values($totals)), '']],
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
        );
    }
}
