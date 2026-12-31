<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Aprobacion;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** El Excel de Aprobar liquidación > Buscar: todas las que encuentran los filtros, y no solo la página. */
final readonly class AprobacionesSpreadsheet
{
    public const string ARCHIVO = 'aprobaciones_nomina.xlsx';

    /** @param  list<AprobacionEncontrada>  $aprobaciones */
    public function __construct(
        private Issuer $issuer,
        private AprobacionSearch $search,
        private array $aprobaciones,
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
            ['title' => 'Tercero', 'width' => 16, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Nombre', 'width' => 38, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Descripción', 'width' => 42, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Liquidación', 'width' => 12, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'CDP', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'RP', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Valor', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Estado', 'width' => 20, 'type' => ListingSpreadsheet::CODE],
        ];
        $filas = array_map(static fn (AprobacionEncontrada $una): array => ListingSpreadsheet::row([
            $una->numero, $una->fecha, implode('/', array_reverse(explode('-', $una->mes))), $una->tercero, $una->nombre, $una->descripcion, $una->liquidacion, $una->cdp, $una->rp, $una->valor, $una->estado->label(),
        ], $una->estado === EstadoAprobacion::Anulada ? ListingSpreadsheet::MUTED : ''), $this->aprobaciones);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Aprobaciones de nómina',
            $this->search->label(),
            $columnas,
            $filas,
            $this->generatedAt,
            notes: ['Aprobaciones: '.count($this->aprobaciones)],
            logoPath: $this->logoPath,
            sheetName: 'Aprobaciones',
            subject: 'Gestión Humana',
        ))->build();
    }
}
