<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConsolidadoRp;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * El PDF del reporte de compromisos, en hojas horizontales: las columnas de
 * la pantalla, con el documento y el nombre del tercero juntos, y el total al
 * final. La descripción y el objeto se recortan para que quepan varias filas
 * por hoja; completos van en el Excel. La legacy no tenía PDF.
 */
final readonly class ConsolidadoRpPdf
{
    /** Los caracteres que se imprimen de la descripción y del objeto. */
    private const int LARGO_TEXTO = 90;

    public function __construct(
        private Issuer $issuer,
        private ConsolidadoRp $consolidado,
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
        $filas = array_map(static fn (FilaConsolidadoRp $fila): array => [
            $fila->rp,
            $fila->rubro,
            $corto($fila->descripcion),
            $fila->fechaMostrada(),
            $fila->cdp,
            trim($fila->documento.' '.$fila->tercero),
            $corto($fila->objeto),
            $fila->contrato,
            $money($fila->compromiso),
            $money($fila->obligacion),
            $money($fila->saldo()),
            $money($fila->pago),
            $money($fila->porPagar()),
        ], $this->consolidado->filas);
        $valor = static fn (string $titulo): array => ['label' => $titulo, 'width' => 19.0, 'align' => 'R'];

        return new ListingPdf(
            $this->issuer,
            ConsolidadoRp::TITULO,
            [
                'Fechas' => $filtros->rango(),
                'Dependencia' => $filtros::resumir($filtros->dependencias),
                'Vig. gasto / tipo' => $filtros::resumir($filtros->vigenciasGasto).' / '.($filtros->tipo === '' ? 'Todos' : $filtros->tipo),
            ],
            [
                ['label' => 'RP', 'width' => 9.0, 'align' => 'C'],
                ['label' => 'Rubro', 'width' => 27.0],
                ['label' => 'Descripción'],
                ['label' => 'Fecha', 'width' => 14.0, 'align' => 'C'],
                ['label' => 'CDP', 'width' => 9.0, 'align' => 'C'],
                ['label' => 'Tercero'],
                ['label' => 'Objeto'],
                ['label' => 'Contrato', 'width' => 13.0, 'align' => 'C'],
                $valor('Compromiso'),
                $valor('Obligaciones'),
                $valor('Saldo'),
                $valor('Pagos'),
                $valor('Por pagar'),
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
