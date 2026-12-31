<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Preliquidacion;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** El Excel de Preliquidación > Buscar: todas las que encuentran los filtros, y no solo la página. */
final readonly class PreliquidacionesSpreadsheet
{
    public const string ARCHIVO = 'preliquidaciones_nomina.xlsx';

    /** @param  list<PreliquidacionEncontrada>  $preliquidaciones */
    public function __construct(
        private Issuer $issuer,
        private PreliquidacionSearch $search,
        private array $preliquidaciones,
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
            ['title' => 'Descripción', 'width' => 48, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Pagos', 'width' => 48, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Personas', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Valor', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Liquidación', 'width' => 12, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Estado', 'width' => 19, 'type' => ListingSpreadsheet::CODE],
        ];
        $filas = array_map(static fn (PreliquidacionEncontrada $una): array => ListingSpreadsheet::row([
            $una->id, $una->fecha, implode('/', array_reverse(explode('-', $una->mes))), $una->descripcion, $una->pagos, $una->personas, $una->total, $una->liquidacion, PreliquidacionEncontrada::ESTADOS[$una->estado],
        ], $una->estado === PreliquidacionEncontrada::ANULADA ? ListingSpreadsheet::MUTED : ''), $this->preliquidaciones);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Preliquidaciones de nómina',
            $this->search->label(),
            $columnas,
            $filas,
            $this->generatedAt,
            notes: ['Preliquidaciones: '.count($this->preliquidaciones)],
            logoPath: $this->logoPath,
            sheetName: 'Preliquidaciones',
            subject: 'Gestión Humana',
        ))->build();
    }
}
