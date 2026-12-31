<?php

declare(strict_types=1);

namespace Modules\Contratacion\ReporteContratos;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/** El PDF de la sección SGP: una fila por contrato y fuente, para que sumen. */
final readonly class ReporteContratosSgpPdf
{
    private const int LARGO_OBJETO = 110;

    public function __construct(
        private Issuer $issuer,
        private ReporteContratosSgp $reporte,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $dinero = static fn (float $valor): string => number_format($valor, 2);
        $filas = [];
        foreach ($this->reporte->contratos as $sgp) {
            $contrato = $sgp->contrato;
            foreach ($sgp->elegidas as $fuente) {
                $filas[] = [
                    $contrato->numero(),
                    trim($contrato->principal->documento.' '.$contrato->principal->contratista),
                    mb_strimwidth($contrato->principal->objeto, 0, self::LARGO_OBJETO, '…', 'UTF-8'),
                    $contrato->estado()->value,
                    $fuente->participacion->nombre(),
                    trim($fuente->codigo.' '.$fuente->nombre),
                    ...array_map($dinero, array_values($fuente->cifras())),
                ];
            }
        }
        $centrada = static fn (string $titulo, float $ancho): array => ['label' => $titulo, 'width' => $ancho, 'align' => 'C'];

        return new ListingPdf(
            $this->issuer,
            ReporteContratosSgp::TITULO,
            [
                'Fechas' => $this->reporte->reporte->filtros->rango(),
                'Filtros' => mb_strimwidth($this->reporte->descripcion(), 0, 60, '…', 'UTF-8'),
                'Contratos' => (string) count($this->reporte->contratos),
            ],
            [
                $centrada('Contrato', 14.0),
                ['label' => 'Contratista'],
                ['label' => 'Objeto'],
                $centrada('Estado', 17.0),
                $centrada('Participación', 22.0),
                ['label' => 'Fuente'],
                ...array_map(static fn (string $titulo): array => ['label' => $titulo, 'width' => 20.0, 'align' => 'R'], array_values(ReporteContratosSgp::CIFRAS)),
            ],
            $filas,
            ['label' => 'Total', 'values' => array_map($dinero, array_values($this->reporte->totales()))],
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
            fontSize: 6.0,
        );
    }
}
