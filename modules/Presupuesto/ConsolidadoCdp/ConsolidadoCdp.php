<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConsolidadoCdp;

use Modules\Presupuesto\ConsolidadoRp\ExpedidosPorMes;
use Modules\Presupuesto\ConsolidadoRp\FiltrosConsolidadoRp;
use Modules\Presupuesto\ConsolidadoRp\PagoSinRp;

/**
 * El reporte de disponibilidades leído: los filtros, las filas, sus totales y
 * los CDP expedidos por mes (las gráficas).
 */
final readonly class ConsolidadoCdp
{
    public const string TITULO = 'Reporte de disponibilidades';

    /**
     * @param  list<FilaConsolidadoCdp>  $filas
     * @param  array{dependencia?: array<string, string>, vigencia?: array<string, string>, tipo?: array<string, string>}  $nombres  los de los filtros, por código
     * @param  list<PagoSinRp>  $pagosSinRp  los egresos del rango que no están en ninguna fila
     */
    public function __construct(
        public FiltrosConsolidadoRp $filtros,
        public array $filas,
        public array $nombres = [],
        public array $pagosSinRp = [],
    ) {
    }

    /**
     * @return array{disponibilidad: float, compromiso: float, saldo: float, obligacion: float, pago: float}
     */
    public function totales(): array
    {
        $suma = fn (callable $valor): float => round(array_sum(array_map($valor, $this->filas)), 2) + 0.0;

        return [
            'disponibilidad' => $suma(fn (FilaConsolidadoCdp $fila): float => $fila->disponibilidad),
            'compromiso' => $suma(fn (FilaConsolidadoCdp $fila): float => $fila->compromiso),
            'saldo' => $suma(fn (FilaConsolidadoCdp $fila): float => $fila->saldo()),
            'obligacion' => $suma(fn (FilaConsolidadoCdp $fila): float => $fila->obligacion),
            'pago' => $suma(fn (FilaConsolidadoCdp $fila): float => $fila->pago),
        ];
    }

    /**
     * Los CDP expedidos por mes, sin descontar las reversiones.
     *
     * @return list<array{mes: string, cantidad: int, valor: float}>
     */
    public function meses(): array
    {
        $expedidos = new ExpedidosPorMes();
        foreach ($this->filas as $fila) {
            $expedidos->sumar($fila->fecha, $fila->vigencia.'|'.$fila->cdp, $fila->expedido);
        }

        return $expedidos->meses($this->filtros);
    }

    public function clasificadores(): string
    {
        return $this->filtros->descripcion($this->nombres);
    }

    /**
     * El aviso de los egresos que no están en ninguna fila, o '' si no hay. La
     * pantalla escribe los valores con coma decimal; los archivos, con punto.
     */
    public function notaSinRp(string $decimales = '.', string $miles = ','): string
    {
        $resumen = PagoSinRp::resumen($this->pagosSinRp, $decimales, $miles);

        return $resumen === '' ? '' : $resumen.': no están en Pagos. No depende de los demás filtros.';
    }

    public function nombreArchivo(string $extension): string
    {
        return 'reporte-disponibilidades-'.$this->filtros->fechaInicial.'-'.$this->filtros->fechaFinal.'.'.$extension;
    }
}
