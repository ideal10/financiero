<?php

declare(strict_types=1);

namespace Modules\Contratacion\ReporteContratos;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * El PDF del reporte de contratos, un contrato por fila. El objeto se recorta;
 * completo, con la modalidad, el supervisor y las alertas, va en el Excel.
 */
final readonly class ReporteContratosPdf
{
    private const int LARGO_OBJETO = 110;

    public function __construct(
        private Issuer $issuer,
        private ReporteContratos $reporte,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $dinero = static fn (float $valor): string => number_format($valor, 2);
        $filas = array_map(static fn (ContratoReportado $contrato): array => [
            $contrato->numero(),
            trim($contrato->principal->documento.' '.$contrato->principal->contratista),
            mb_strimwidth($contrato->principal->objeto, 0, self::LARGO_OBJETO, '…', 'UTF-8'),
            ContratoReportado::mostrar($contrato->principal->inicio),
            ContratoReportado::mostrar($contrato->terminacion()),
            $contrato->estado()->value,
            implode(', ', array_map(static fn (RpContrato $rp): string => $rp->numero, array_slice($contrato->rps, 0, 6))).(count($contrato->rps) > 6 ? '…' : ''),
            ...array_map($dinero, array_values($contrato->cifras())),
        ], $this->reporte->contratos);
        $centrada = static fn (string $titulo, float $ancho): array => ['label' => $titulo, 'width' => $ancho, 'align' => 'C'];

        return new ListingPdf(
            $this->issuer,
            ReporteContratos::TITULO,
            [
                'Fechas' => $this->reporte->filtros->rango(),
                'Filtros' => mb_strimwidth($this->reporte->descripcion(), 0, 60, '…', 'UTF-8'),
                'Contratos' => (string) count($this->reporte->contratos),
            ],
            [
                $centrada('Contrato', 13.0),
                ['label' => 'Contratista'],
                ['label' => 'Objeto'],
                $centrada('Inicio', 13.5),
                $centrada('Terminación', 16.0),
                $centrada('Estado', 15.0),
                $centrada('RP', 11.0),
                ...array_map(static fn (string $titulo): array => ['label' => $titulo, 'width' => $titulo === 'Comprometido' ? 19.5 : 17.5, 'align' => 'R'], array_values(ReporteContratos::CIFRAS)),
            ],
            $filas,
            ['label' => 'Total', 'values' => array_map($dinero, array_values($this->reporte->totales()))],
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
            fontSize: 5.5,
        );
    }
}
