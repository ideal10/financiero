<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConsolidadoRp;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel del reporte de compromisos: las catorce columnas de
 * consolidado-rp-excel.php, con los valores como números. La legacy los
 * escribía como texto, dejaba vacía la descripción y no aplicaba los filtros
 * de saldo y de por pagar.
 */
final readonly class ConsolidadoRpSpreadsheet
{
    public function __construct(
        private Issuer $issuer,
        private ConsolidadoRp $consolidado,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $filas = array_map(fn (FilaConsolidadoRp $fila): array => ListingSpreadsheet::row([
            $fila->rp,
            $fila->rubro,
            $fila->descripcion,
            $fila->fechaMostrada(),
            $fila->cdp,
            $fila->documento,
            $fila->tercero,
            $fila->objeto,
            $fila->contrato,
            $fila->compromiso,
            $fila->obligacion,
            $fila->saldo(),
            $fila->pago,
            $fila->porPagar(),
        ]), $this->consolidado->filas);
        $columna = static fn (string $titulo, int $ancho, string $tipo = ListingSpreadsheet::TEXT): array => ['title' => $titulo, 'width' => $ancho, 'type' => $tipo];
        $valor = static fn (string $titulo): array => $columna($titulo, 19, ListingSpreadsheet::AMOUNT);

        return (new ListingSpreadsheet(
            $this->issuer,
            ConsolidadoRp::TITULO,
            $this->consolidado->filtros->rango().' · '.$this->consolidado->clasificadores(),
            [
                $columna('RP', 10, ListingSpreadsheet::CODE),
                $columna('Rubro', 42),
                $columna('Descripción', 50),
                $columna('Fecha compromiso', 13, ListingSpreadsheet::DATE),
                $columna('CDP', 10, ListingSpreadsheet::CODE),
                $columna('Documento', 16, ListingSpreadsheet::CODE),
                $columna('Nombre', 38),
                $columna('Objeto', 55),
                $columna('Contrato', 14, ListingSpreadsheet::CODE),
                $valor('Compromiso'),
                $valor('Obligaciones'),
                $valor('Saldo compromiso'),
                $valor('Pagos'),
                $valor('Por pagar'),
            ],
            $filas,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => array_combine(range(9, 13), array_values($this->consolidado->totales()))],
            notes: PagoSinRp::notas($this->consolidado->notaSinRp(), $this->consolidado->pagosSinRp),
            logoPath: $this->logoPath,
            sheetName: 'Compromisos',
            subject: 'Presupuesto',
        ))->build();
    }
}
