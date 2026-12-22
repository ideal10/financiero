<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConsolidadoCdp;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * El PDF del reporte de disponibilidades, con las columnas de la pantalla. La
 * legacy no tenía PDF. La descripción y el objeto se recortan; el Excel los
 * trae completos.
 */
final readonly class ConsolidadoCdpPdf
{
    /** Los caracteres que se imprimen de la descripción y del objeto. */
    private const int LARGO_TEXTO = 90;

    public function __construct(
        private Issuer $issuer,
        private ConsolidadoCdp $consolidado,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $corto = static fn (string $texto): string => mb_strimwidth($texto, 0, self::LARGO_TEXTO, '…', 'UTF-8');
        $filtros = $this->consolidado->filtros;
        $money = static fn (float $valor): string => number_format($valor, 2);
        $filas = array_map(static fn (FilaConsolidadoCdp $fila): array => [
            $fila->cdp,
            $fila->rubro,
            $corto($fila->descripcion),
            $fila->fechaMostrada(),
            $fila->solicitante,
            $corto($fila->objeto),
            $money($fila->disponibilidad),
            $money($fila->compromiso),
            $money($fila->saldo()),
            $money($fila->obligacion),
            $money($fila->pago),
        ], $this->consolidado->filas);
        $valor = static fn (string $titulo): array => ['label' => $titulo, 'width' => 19.0, 'align' => 'R'];

        return new ListingPdf(
            $this->issuer,
            ConsolidadoCdp::TITULO,
            [
                'Fechas' => $filtros->rango(),
                'Dependencia' => $filtros::resumir($filtros->dependencias),
                'Vig. gasto / tipo' => $filtros::resumir($filtros->vigenciasGasto).' / '.($filtros->tipo === '' ? 'Todos' : $filtros->tipo),
            ],
            [
                ['label' => 'CDP', 'width' => 9.0, 'align' => 'C'],
                ['label' => 'Rubro', 'width' => 27.0],
                ['label' => 'Descripción'],
                ['label' => 'Fecha', 'width' => 14.0, 'align' => 'C'],
                ['label' => 'Solicitante', 'width' => 30.0],
                ['label' => 'Objeto'],
                $valor('Disponibilidad'),
                $valor('Comprometido'),
                $valor('Saldo'),
                $valor('Obligaciones'),
                $valor('Pagos'),
            ],
            $filas,
            ['label' => 'Total', 'values' => array_map($money, array_values($this->consolidado->totales()))],
            summary: $this->consolidado->pagosSinRp === [] ? [] : [['label' => 'Aviso', 'value' => $this->consolidado->notaSinRp()]],
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
            fontSize: 5.5,
        );
    }
}
