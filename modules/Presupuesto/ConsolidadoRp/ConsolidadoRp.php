<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConsolidadoRp;

/**
 * El reporte de compromisos leído: los filtros, las filas, sus totales y
 * los RP expedidos por mes (las gráficas).
 */
final readonly class ConsolidadoRp
{
    public const string TITULO = 'Reporte de compromisos';

    /**
     * @param  list<FilaConsolidadoRp>  $filas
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
     * @return array{compromiso: float, obligacion: float, saldo: float, pago: float, por_pagar: float}
     */
    public function totales(): array
    {
        $suma = fn (callable $valor): float => round(array_sum(array_map($valor, $this->filas)), 2) + 0.0;

        return [
            'compromiso' => $suma(fn (FilaConsolidadoRp $fila): float => $fila->compromiso),
            'obligacion' => $suma(fn (FilaConsolidadoRp $fila): float => $fila->obligacion),
            'saldo' => $suma(fn (FilaConsolidadoRp $fila): float => $fila->saldo()),
            'pago' => $suma(fn (FilaConsolidadoRp $fila): float => $fila->pago),
            'por_pagar' => $suma(fn (FilaConsolidadoRp $fila): float => $fila->porPagar()),
        ];
    }

    /**
     * Los RP expedidos por mes, sin descontar las reversiones.
     *
     * @return list<array{mes: string, cantidad: int, valor: float}>
     */
    public function meses(): array
    {
        $expedidos = new ExpedidosPorMes();
        foreach ($this->filas as $fila) {
            $expedidos->sumar($fila->fecha, $fila->vigencia.'|'.$fila->rp, $fila->expedido);
        }

        return $expedidos->meses($this->filtros);
    }

    /**
     * Los filtros elegidos con sus nombres, para el encabezado de los
     * archivos.
     */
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

        return $resumen === '' ? '' : $resumen.': no están en Pagos, y su RP puede salir por pagar sin estarlo. No depende de los demás filtros.';
    }

    public function nombreArchivo(string $extension): string
    {
        return 'reporte-compromisos-'.$this->filtros->fechaInicial.'-'.$this->filtros->fechaFinal.'.'.$extension;
    }
}
