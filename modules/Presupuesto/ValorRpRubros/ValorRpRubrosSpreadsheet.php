<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ValorRpRubros;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel: las once columnas de ccp-buscarSaldosRpRubroExcel.php, con las
 * fechas del reporte y el total.
 */
final readonly class ValorRpRubrosSpreadsheet
{
    public function __construct(
        private Issuer $issuer,
        private ValorRpRubros $reporte,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columna = static fn (string $titulo, int $ancho, string $tipo = ListingSpreadsheet::TEXT): array => ['title' => $titulo, 'width' => $ancho, 'type' => $tipo];

        return (new ListingSpreadsheet(
            $this->issuer,
            ValorRpRubros::TITULO,
            $this->reporte->filtros->rango(),
            [
                $columna('Rubro presupuestal', 48),
                $columna('Nombre rubro', 60),
                $columna('Fuente', 16, ListingSpreadsheet::CODE),
                $columna('Nombre fuente', 40),
                $columna('RP', 10, ListingSpreadsheet::CODE),
                $columna('CDP', 10, ListingSpreadsheet::CODE),
                $columna('Fecha RP', 13, ListingSpreadsheet::DATE),
                $columna('Tercero', 42),
                $columna('Contrato', 14, ListingSpreadsheet::CODE),
                $columna('Objeto', 55),
                $columna('Valor', 19, ListingSpreadsheet::AMOUNT),
            ],
            array_map(fn (FilaValorRp $fila): array => ListingSpreadsheet::row([
                $fila->rubro,
                $fila->nombreRubro,
                $fila->fuente,
                $fila->nombreFuente,
                $fila->rp,
                $fila->cdp,
                $fila->fechaMostrada(),
                $fila->tercero,
                $fila->contrato,
                $fila->objeto,
                $fila->valor,
            ]), $this->reporte->filas),
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [10 => $this->reporte->total()]],
            logoPath: $this->logoPath,
            sheetName: 'RP por rubros',
            subject: 'Presupuesto',
        ))->build();
    }
}
