<?php

declare(strict_types=1);

namespace Modules\GestionHumana\SolicitudCdpNomina;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** El Excel de Solicitud de CDP > Buscar: todas las que encuentran los filtros, y no solo la página. */
final readonly class SolicitudesSpreadsheet
{
    public const string ARCHIVO = 'solicitudes_cdp_nomina.xlsx';

    /** @param  list<SolicitudEncontrada>  $solicitudes */
    public function __construct(
        private Issuer $issuer,
        private SolicitudSearch $search,
        private array $solicitudes,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columnas = [
            ['title' => 'Número', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Fecha', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
            ['title' => 'Mes de la nómina', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Objeto', 'width' => 50, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Liquidación', 'width' => 12, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'CDP', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Total', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 20, 'type' => ListingSpreadsheet::CODE],
        ];
        $filas = array_map(static fn (SolicitudEncontrada $una): array => ListingSpreadsheet::row([
            $una->numero, $una->fecha, implode('/', array_reverse(explode('-', $una->mes))), $una->descripcion, $una->liquidacion, $una->cdp, $una->total, $una->estado->label(),
        ], $una->estado === EstadoSolicitud::Anulada ? ListingSpreadsheet::MUTED : ''), $this->solicitudes);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Solicitudes de CDP de nómina',
            $this->search->label(),
            $columnas,
            $filas,
            $this->generatedAt,
            notes: ['Solicitudes: '.count($this->solicitudes)],
            logoPath: $this->logoPath,
            sheetName: 'Solicitudes',
            subject: 'Gestión Humana',
        ))->build();
    }
}
