<?php

declare(strict_types=1);

namespace Modules\Presupuesto\AuxiliarComprobantes;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * El PDF del auxiliar por comprobante, en hojas horizontales: las columnas
 * de la pantalla, el total al final y el resumen arriba. La legacy no tenía
 * PDF.
 */
final readonly class AuxiliarComprobantesPdf
{
    public function __construct(
        private Issuer $issuer,
        private AuxiliarComprobantes $auxiliar,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $money = static fn (float $value): string => '$'.number_format($value, 2);
        $filas = array_map(fn (Comprobante $c): array => ['cells' => self::celdas($c, $money), 'kind' => ''], $this->auxiliar->comprobantes);
        $filas[] = ['cells' => ['Total', '', '', '', '', '', $money($this->auxiliar->valor()), $money($this->auxiliar->valorReversado()), '', '', '', ''], 'kind' => 'subtotal'];

        return new ListingPdf(
            $this->issuer,
            $this->auxiliar->titulo(),
            [
                'Fechas' => $this->auxiliar->filtros->rango(),
                'Rubro' => $this->auxiliar->rubro(),
                'Clasificadores' => $this->auxiliar->clasificadores(),
            ],
            [
                ['label' => 'Número', 'width' => 14.0, 'align' => 'C'],
                ['label' => 'Fecha', 'width' => 16.0, 'align' => 'C'],
                ['label' => 'Objeto'],
                ['label' => 'Mov.', 'width' => 9.0, 'align' => 'C'],
                ['label' => 'Cuenta CCPET', 'width' => 40.0],
                ['label' => 'CPC', 'width' => 30.0],
                ['label' => 'Valor', 'width' => 24.0, 'align' => 'R'],
                ['label' => 'Reversado', 'width' => 22.0, 'align' => 'R'],
                ['label' => 'CDP', 'width' => 13.0, 'align' => 'C'],
                ['label' => 'RP', 'width' => 13.0, 'align' => 'C'],
                ['label' => 'CxP', 'width' => 14.0, 'align' => 'C'],
                ['label' => 'Egreso', 'width' => 14.0, 'align' => 'C'],
            ],
            $filas,
            summary: array_map(fn (array $total): array => ['label' => $total['etiqueta'], 'value' => $money($total['valor'])], $this->auxiliar->resumen()),
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
            fontSize: 6.0,
        );
    }

    /**
     * @param  callable(float): string  $money
     * @return list<string>
     */
    private static function celdas(Comprobante $c, callable $money): array
    {
        $lista = static fn (array $numeros): string => implode(' - ', $numeros);

        return [
            $c->numero,
            $c->fechaMostrada(),
            ($c->esNomina() ? 'Nómina: ' : '').$c->objeto,
            $c->tipoMovimiento,
            $c->cuentaMostrada(),
            $c->cpcMostrado(),
            $money($c->valor),
            $money($c->valorReversado),
            $lista($c->cdps),
            $lista($c->rps),
            $lista($c->cuentasPorPagar()),
            $lista($c->pagos()),
        ];
    }
}
