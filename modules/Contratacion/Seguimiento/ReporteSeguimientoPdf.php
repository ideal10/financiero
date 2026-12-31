<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use App\Spreadsheet\ListingSpreadsheet;

/** El PDF de un reporte del seguimiento. Es de consulta: no está en Firmas pdf y no lleva firmas. */
final readonly class ReporteSeguimientoPdf
{
    /** Los textos largos se recortan; completos van en el Excel. */
    private const int LARGO_TEXTO = 120;

    public function __construct(
        private Issuer $entidad,
        private ReporteSeguimiento $reporte,
        private ?string $logo = null,
        private string $impresoPor = '',
        private string $ip = '',
        private string $impresoEn = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $anchos = [ListingSpreadsheet::AMOUNT => 25.0, ListingSpreadsheet::DATE => 19.0, ListingSpreadsheet::NUMBER => 17.0, ListingSpreadsheet::CODE => 19.0];
        $lados = [ListingSpreadsheet::AMOUNT => 'R', ListingSpreadsheet::TEXT => 'L'];
        $totales = array_map(static fn (float $total): string => number_format($total, 2), array_values($this->reporte->totales()));

        return new ListingPdf(
            $this->entidad,
            $this->reporte->tipo->nombre(),
            ['Fecha' => substr($this->impresoEn, 0, 10), 'Registros' => (string) count($this->reporte->filas)],
            array_map(static fn (array $columna): array => ['label' => $columna['titulo'], 'align' => $lados[$columna['tipo']] ?? 'C'] + (isset($anchos[$columna['tipo']]) ? ['width' => $anchos[$columna['tipo']]] : []), $this->reporte->columnas),
            array_map(fn (array $fila): array => array_map(static fn (array $columna): string => match ($columna['tipo']) {
                ListingSpreadsheet::AMOUNT => number_format((float) $fila[$columna['key']], 2),
                ListingSpreadsheet::DATE => Fecha::mostrar((string) $fila[$columna['key']]),
                default => mb_strimwidth((string) $fila[$columna['key']], 0, self::LARGO_TEXTO, '…', 'UTF-8'),
            }, $this->reporte->columnas), $this->reporte->filas),
            $totales === [] ? null : ['label' => 'Total', 'values' => $totales],
            summary: [['label' => 'Filtros', 'value' => $this->reporte->filtros]],
            logoPath: $this->logo,
            printedBy: $this->impresoPor,
            ipAddress: $this->ip,
            printedAt: $this->impresoEn,
            fontSize: 6.5,
        );
    }
}
