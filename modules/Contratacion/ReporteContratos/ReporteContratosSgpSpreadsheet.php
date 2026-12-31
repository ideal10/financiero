<?php

declare(strict_types=1);

namespace Modules\Contratacion\ReporteContratos;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/** El Excel de la sección SGP: una fila por contrato y fuente, para filtrar y sumar. */
final readonly class ReporteContratosSgpSpreadsheet
{
    /** La columna de la primera cifra. */
    private const int PRIMERA_CIFRA = 15;

    public function __construct(
        private Issuer $issuer,
        private ReporteContratosSgp $reporte,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $filas = [];
        foreach ($this->reporte->contratos as $sgp) {
            foreach ($sgp->elegidas as $fuente) {
                $filas[] = $this->fila($sgp, $fuente);
            }
        }
        $columna = static fn (string $titulo, int $ancho, string $tipo = ListingSpreadsheet::TEXT): array => ['title' => $titulo, 'width' => $ancho, 'type' => $tipo];
        $totales = [];
        foreach (array_values($this->reporte->totales()) as $i => $total) {
            $totales[self::PRIMERA_CIFRA + $i] = $total;
        }

        return (new ListingSpreadsheet(
            $this->issuer,
            ReporteContratosSgp::TITULO,
            $this->reporte->reporte->filtros->rango().' · '.$this->reporte->descripcion(),
            [
                $columna('Contrato', 14, ListingSpreadsheet::CODE),
                $columna('Vigencia', 10, ListingSpreadsheet::CODE),
                $columna('Tipo', 30),
                $columna('Documento', 16, ListingSpreadsheet::CODE),
                $columna('Contratista', 38),
                $columna('Objeto', 60),
                $columna('Supervisor', 32),
                $columna('Inicio', 13, ListingSpreadsheet::DATE),
                $columna('Terminación', 13, ListingSpreadsheet::DATE),
                $columna('Estado', 20),
                $columna('Participación', 26),
                $columna('Recurso', 16),
                $columna('Fuente', 14, ListingSpreadsheet::CODE),
                $columna('Nombre de la fuente', 44),
                $columna('Revisión SGP', 40),
                ...array_map(static fn (string $titulo): array => $columna($titulo.' SGP', 19, ListingSpreadsheet::AMOUNT), array_values(ReporteContratosSgp::CIFRAS)),
            ],
            $filas,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => $totales],
            logoPath: $this->logoPath,
            sheetName: 'Contratos SGP',
            subject: 'Presupuesto',
        ))->build();
    }

    /**
     * @return array{cells: list<string|int|float|null>, kind: string}
     */
    private function fila(ContratoSgp $sgp, FuenteContrato $fuente): array
    {
        $contrato = $sgp->contrato;
        $registro = $contrato->principal;

        return ListingSpreadsheet::row([
            $contrato->numero(),
            $registro->vigencia,
            $contrato->tipo(),
            $registro->documento,
            $registro->contratista,
            $registro->objeto,
            $contrato->supervisor()->nombreSupervisor ?: $contrato->supervisor()->supervisor,
            ContratoReportado::mostrar($registro->inicio),
            ContratoReportado::mostrar($contrato->terminacion()),
            $contrato->estado()->value,
            $fuente->participacion->nombre(),
            $fuente->recurso->nombre(),
            $fuente->codigo,
            $fuente->nombre,
            implode(', ', array_map(static fn (AlertaSgp $alerta): string => $alerta->value, $sgp->alertas())),
            ...array_values($fuente->cifras()),
        ]);
    }
}
