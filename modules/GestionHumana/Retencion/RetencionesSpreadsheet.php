<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Retencion;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** El Excel de Retenciones > Buscar: todas las que encuentran los filtros, y no solo la página. */
final readonly class RetencionesSpreadsheet
{
    public const string ARCHIVO = 'retenciones_nomina.xlsx';

    /** @param  list<RetencionEncontrada>  $retenciones */
    public function __construct(
        private Issuer $issuer,
        private RetencionSearch $search,
        private array $retenciones,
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
            ['title' => 'Preliquidación', 'width' => 14, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Descripción', 'width' => 56, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Personas', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Retención', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Liquidación', 'width' => 12, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Estado', 'width' => 19, 'type' => ListingSpreadsheet::CODE],
        ];
        $filas = array_map(static fn (RetencionEncontrada $una): array => ListingSpreadsheet::row([
            $una->id, $una->fecha, implode('/', array_reverse(explode('-', $una->mes))), $una->preliquidacion, $una->descripcion, $una->personas, $una->total, $una->liquidacion, RetencionEncontrada::ESTADOS[$una->estado],
        ], $una->estado === RetencionEncontrada::ANULADA ? ListingSpreadsheet::MUTED : ''), $this->retenciones);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Retenciones de nómina',
            $this->search->label(),
            $columnas,
            $filas,
            $this->generatedAt,
            notes: ['Retenciones: '.count($this->retenciones)],
            logoPath: $this->logoPath,
            sheetName: 'Retenciones',
            subject: 'Gestión Humana',
        ))->build();
    }
}
