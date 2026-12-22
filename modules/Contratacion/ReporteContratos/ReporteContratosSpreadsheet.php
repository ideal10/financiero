<?php

declare(strict_types=1);

namespace Modules\Contratacion\ReporteContratos;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel del reporte de contratos: un contrato por fila con todos sus datos
 * y, en gris debajo, sus adiciones. Los totales no suman esas filas.
 */
final readonly class ReporteContratosSpreadsheet
{
    /** La columna de la primera cifra. */
    private const int PRIMERA_CIFRA = 17;

    public function __construct(
        private Issuer $issuer,
        private ReporteContratos $reporte,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $filas = [];
        foreach ($this->reporte->contratos as $contrato) {
            $filas[] = $this->fila($contrato);
            foreach ($contrato->adiciones as $adicion) {
                $filas[] = $this->adicion($adicion);
            }
        }
        $columna = static fn (string $titulo, int $ancho, string $tipo = ListingSpreadsheet::TEXT): array => ['title' => $titulo, 'width' => $ancho, 'type' => $tipo];
        $totales = [];
        foreach (array_values($this->reporte->totales()) as $i => $total) {
            $totales[self::PRIMERA_CIFRA + $i] = $total;
        }

        return (new ListingSpreadsheet(
            $this->issuer,
            ReporteContratos::TITULO,
            $this->reporte->filtros->rango().' · '.$this->reporte->descripcion(),
            [
                $columna('Fila', 11),
                $columna('Contrato', 14, ListingSpreadsheet::CODE),
                $columna('Vigencia', 10, ListingSpreadsheet::CODE),
                $columna('Tipo', 30),
                $columna('Modalidad', 26),
                $columna('Código SECOP', 16, ListingSpreadsheet::CODE),
                $columna('Documento', 16, ListingSpreadsheet::CODE),
                $columna('Contratista', 38),
                $columna('Objeto', 60),
                $columna('Supervisor', 32),
                $columna('Inicio', 13, ListingSpreadsheet::DATE),
                $columna('Terminación', 13, ListingSpreadsheet::DATE),
                $columna('Plazo', 18),
                $columna('CDP', 12, ListingSpreadsheet::CODE),
                $columna('RP', 16, ListingSpreadsheet::CODE),
                $columna('Estado', 20),
                $columna('Alertas', 40),
                ...array_map(static fn (string $titulo): array => $columna($titulo, 19, ListingSpreadsheet::AMOUNT), array_values(ReporteContratos::CIFRAS)),
            ],
            $filas,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => $totales],
            logoPath: $this->logoPath,
            sheetName: 'Contratos',
            subject: 'Presupuesto',
        ))->build();
    }

    /**
     * @return array{cells: list<string|int|float|null>, kind: string}
     */
    private function fila(ContratoReportado $contrato): array
    {
        $registro = $contrato->principal;
        $cdps = array_unique(array_map(static fn (RegistroLeido $otro): string => $otro->cdp, [$registro, ...$contrato->adiciones]));

        return ListingSpreadsheet::row([
            'Contrato',
            $contrato->numero(),
            $registro->vigencia,
            $contrato->tipo(),
            $registro->nombreModalidad,
            $registro->secop,
            $registro->documento,
            $registro->contratista,
            $registro->objeto,
            $contrato->supervisor()->nombreSupervisor ?: $contrato->supervisor()->supervisor,
            ContratoReportado::mostrar($registro->inicio),
            ContratoReportado::mostrar($contrato->terminacion()),
            $registro->plazo(),
            implode(', ', $cdps),
            implode(', ', array_map(static fn (RpContrato $rp): string => $rp->numero, $contrato->rps)),
            $contrato->estado()->value,
            implode(', ', array_map(static fn (AlertaContrato $alerta): string => $alerta->value, $contrato->alertas())),
            ...array_values($contrato->cifras()),
        ]);
    }

    /**
     * @return array{cells: list<string|int|float|null>, kind: string}
     */
    private function adicion(RegistroLeido $adicion): array
    {
        return ListingSpreadsheet::row([
            'Adición',
            $adicion->contrato,
            $adicion->vigencia,
            '',
            $adicion->nombreModalidad,
            $adicion->secop,
            $adicion->documento,
            $adicion->contratista,
            $adicion->objeto,
            $adicion->nombreSupervisor ?: $adicion->supervisor,
            ContratoReportado::mostrar($adicion->inicio),
            ContratoReportado::mostrar($adicion->terminacion),
            $adicion->plazo(),
            $adicion->cdp,
            '',
            '',
            $adicion->esAdicion ? '' : AlertaContrato::AdicionSinMarcar->value,
            '',
            $adicion->valor,
            '',
            '',
            '',
            '',
            '',
            '',
        ], ListingSpreadsheet::MUTED);
    }
}
