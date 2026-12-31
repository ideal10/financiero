<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Pago;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** El Excel de Pago de empleados > Buscar: todos los que encuentran los filtros, y no solo la página. */
final readonly class PagosSpreadsheet
{
    public const string ARCHIVO = 'pagos_empleados.xlsx';

    /** @param  list<PagoEncontrado>  $pagos */
    public function __construct(
        private Issuer $issuer,
        private PagoSearch $search,
        private array $pagos,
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
            ['title' => 'Tipo de pago', 'width' => 14, 'type' => ListingSpreadsheet::CODE],
            ['title' => 'Preliquidación', 'width' => 14, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Descripción', 'width' => 56, 'type' => ListingSpreadsheet::TEXT],
            ['title' => 'Personas', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Neto a pagar', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
            ['title' => 'Solicitud de CDP', 'width' => 12, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Planilla', 'width' => 10, 'type' => ListingSpreadsheet::NUMBER],
            ['title' => 'Estado', 'width' => 28, 'type' => ListingSpreadsheet::CODE],
        ];
        $filas = array_map(static fn (PagoEncontrado $uno): array => ListingSpreadsheet::row([
            $uno->id, $uno->fecha, implode('/', array_reverse(explode('-', $uno->mes))), PagoEncontrado::TIPOS[$uno->tipo], $uno->preliquidacion ?: null, $uno->descripcion, $uno->personas, $uno->neto, $uno->solicitud, $uno->planilla, $uno->estado->label(),
        ], $uno->estado === EstadoPago::Anulado ? ListingSpreadsheet::MUTED : ''), $this->pagos);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Pago de empleados y descuentos',
            $this->search->label(),
            $columnas,
            $filas,
            $this->generatedAt,
            notes: ['Pagos: '.count($this->pagos)],
            logoPath: $this->logoPath,
            sheetName: 'Pagos',
            subject: 'Gestión Humana',
        ))->build();
    }
}
