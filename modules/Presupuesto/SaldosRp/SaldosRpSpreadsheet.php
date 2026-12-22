<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SaldosRp;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de los saldos, por rubro o acumulado, con las columnas de la
 * pantalla, los nombres en columna aparte y el total.
 */
final readonly class SaldosRpSpreadsheet
{
    public function __construct(
        private Issuer $issuer,
        private SaldosRp $reporte,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $columna = static fn (string $titulo, int $ancho, string $tipo = ListingSpreadsheet::TEXT): array => ['title' => $titulo, 'width' => $ancho, 'type' => $tipo];
        $codigo = static fn (string $titulo, int $ancho): array => $columna($titulo, $ancho, ListingSpreadsheet::CODE);
        $valor = static fn (string $titulo): array => $columna($titulo, 19, ListingSpreadsheet::AMOUNT);
        $columnas = [
            $codigo('Contrato', 14),
            $codigo('RP', 10),
            $codigo('Vigencia', 10),
            $codigo('CDP', 10),
            $columna('Concepto', 55),
            $columna('Fecha RP', 13, ListingSpreadsheet::DATE),
            $codigo('Documento', 16),
            $columna('Tercero', 38),
            ...($this->reporte->filtros->acumulado ? [] : [
                $columna('Rubro', 48),
                $codigo('Cuenta CCPET', 24),
                $columna('Nombre cuenta', 40),
                $codigo('Fuente', 16),
                $columna('Nombre fuente', 40),
                $codigo('CPC', 14),
                $codigo('Medio de pago', 10),
                $codigo('Vigencia del gasto', 10),
                $codigo('BPIN', 20),
                $codigo('Programático', 16),
                $codigo('Sección', 10),
            ]),
            $valor('Valor RP'),
            $valor('Obligado'),
            $valor('Saldo por ejecutar'),
        ];
        $primerValor = count($columnas) - 3;

        return (new ListingSpreadsheet(
            $this->issuer,
            SaldosRp::TITULO,
            $this->reporte->filtros->descripcion(),
            $columnas,
            array_map(static fn (FilaSaldoRp $fila): array => ListingSpreadsheet::row([
                $fila->contrato,
                $fila->rp,
                $fila->vigencia,
                $fila->cdp,
                $fila->concepto,
                $fila->fechaMostrada(),
                $fila->documento,
                $fila->tercero,
                ...($fila->rubro === null ? [] : array_values(get_object_vars($fila->rubro))),
                $fila->valor,
                $fila->obligado,
                $fila->saldo(),
            ]), $this->reporte->filas),
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => array_combine(range($primerValor, $primerValor + 2), array_values($this->reporte->totales()))],
            logoPath: $this->logoPath,
            sheetName: 'Saldos RP',
            subject: 'Presupuesto',
        ))->build();
    }
}
