<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConsolidadoCdp;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Presupuesto\ConsolidadoRp\PagoSinRp;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel del reporte de disponibilidades: las once columnas de
 * consolidado-cdp-excel.php, con la descripción, que en la legacy salía vacía.
 */
final readonly class ConsolidadoCdpSpreadsheet
{
    public function __construct(
        private Issuer $issuer,
        private ConsolidadoCdp $consolidado,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $filas = array_map(fn (FilaConsolidadoCdp $fila): array => ListingSpreadsheet::row([
            $fila->cdp,
            $fila->rubro,
            $fila->descripcion,
            $fila->fechaMostrada(),
            $fila->solicitante,
            $fila->objeto,
            $fila->disponibilidad,
            $fila->compromiso,
            $fila->saldo(),
            $fila->obligacion,
            $fila->pago,
        ]), $this->consolidado->filas);
        $columna = static fn (string $titulo, int $ancho, string $tipo = ListingSpreadsheet::TEXT): array => ['title' => $titulo, 'width' => $ancho, 'type' => $tipo];
        $valor = static fn (string $titulo): array => $columna($titulo, 19, ListingSpreadsheet::AMOUNT);

        return (new ListingSpreadsheet(
            $this->issuer,
            ConsolidadoCdp::TITULO,
            $this->consolidado->filtros->rango().' · '.$this->consolidado->clasificadores(),
            [
                $columna('CDP', 10, ListingSpreadsheet::CODE),
                $columna('Rubro', 42),
                $columna('Descripción', 50),
                $columna('Fecha expedición', 13, ListingSpreadsheet::DATE),
                $columna('Solicitante', 34),
                $columna('Objeto', 55),
                $valor('Disponibilidad'),
                $valor('Comprometido'),
                $valor('Saldo disponible'),
                $valor('Obligaciones'),
                $valor('Pagos'),
            ],
            $filas,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => array_combine(range(6, 10), array_values($this->consolidado->totales()))],
            notes: PagoSinRp::notas($this->consolidado->notaSinRp(), $this->consolidado->pagosSinRp),
            logoPath: $this->logoPath,
            sheetName: 'Disponibilidades',
            subject: 'Presupuesto',
        ))->build();
    }
}
