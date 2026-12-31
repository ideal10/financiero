<?php

declare(strict_types=1);

namespace Modules\GestionHumana\PlanillaAportes;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\GestionHumana\Pago\EstadoPago;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** El Excel de Planilla > Buscar: todas las que encuentran los filtros, y no solo la página. */
final readonly class PlanillasSpreadsheet
{
    public const string ARCHIVO = 'planillas.xlsx';

    /** @param  list<PlanillaEncontrada>  $planillas */
    public function __construct(
        private Issuer $issuer,
        private PlanillaSearch $search,
        private array $planillas,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columnas = [
            ['title' => 'Número', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Mes', 'width' => 11, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Descripción', 'width' => 40, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Pagos', 'width' => 20, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Personas', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Aporta la entidad', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Total', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Solicitud de CDP', 'width' => 12, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Estado', 'width' => 28, 'type' => ListingSpreadsheet::CODE],
        ];
        $filas = array_map(static fn (PlanillaEncontrada $una): array => ListingSpreadsheet::row([
            $una->id, $una->fecha, implode('/', array_reverse(explode('-', $una->mes))), $una->descripcion, implode(', ', $una->pagos), $una->personas, $una->entidad, $una->total, $una->solicitud, $una->estado->label(),
        ], $una->estado === EstadoPago::Anulado ? ListingSpreadsheet::MUTED : ''), $this->planillas);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Planillas de aportes',
            $this->search->label(),
            $columnas,
            $filas,
            $this->generatedAt,
            notes: ['Planillas: '.count($this->planillas)],
            logoPath: $this->logoPath,
            sheetName: 'Planillas',
            subject: 'Gestión Humana',
        ))->build();
    }
}
