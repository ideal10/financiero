<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastos;

/**
 * Las columnas de una fila de la ejecución de gastos. Las que se calculan
 * (definitivo, saldo y las tres del Excel legacy) salen de las demás, con
 * los mismos redondeos de la pantalla legacy: el saldo es el definitivo
 * menos las disponibilidades, cada uno a dos decimales.
 */
final readonly class ValoresEjecucion
{
    public const array COLUMNAS = ['inicial', 'adicion', 'reduccion', 'credito', 'contracredito', 'cdp', 'rp', 'cxp', 'egreso'];

    public function __construct(
        public float $inicial = 0.0,
        public float $adicion = 0.0,
        public float $reduccion = 0.0,
        public float $credito = 0.0,
        public float $contracredito = 0.0,
        public float $cdp = 0.0,
        public float $rp = 0.0,
        public float $cxp = 0.0,
        public float $egreso = 0.0,
    ) {
    }

    /**
     * Estos valores con `$valor` sumado a la columna (una de COLUMNAS).
     */
    public function con(string $columna, float $valor): self
    {
        $valores = $this->toArray();
        $valores[$columna] = round($valores[$columna] + $valor, 2);

        return new self(...$valores);
    }

    public function mas(self $otros): self
    {
        $suma = $this->toArray();
        foreach ($otros->toArray() as $columna => $valor) {
            $suma[$columna] = round($suma[$columna] + $valor, 2);
        }

        return new self(...$suma);
    }

    public function definitivo(): float
    {
        return round($this->inicial + $this->adicion - $this->reduccion + $this->credito - $this->contracredito, 2);
    }

    /**
     * El saldo por disponer: definitivo menos disponibilidades.
     */
    public function saldo(): float
    {
        return round($this->definitivo() - $this->cdp, 2);
    }

    public function saldoPorComprometer(): float
    {
        return round($this->definitivo() - $this->rp, 2);
    }

    public function compromisosEnEjecucion(): float
    {
        return round($this->rp - $this->cxp, 2);
    }

    public function cuentasPorPagar(): float
    {
        return round($this->cxp - $this->egreso, 2);
    }

    /**
     * Si la fila se pinta de amarillo, como en la legacy: saldo negativo, o
     * más compromisos que disponibilidades, más obligaciones que compromisos
     * o más pagos que obligaciones.
     */
    public function alerta(): bool
    {
        return $this->saldo() < 0 || $this->cdp < $this->rp || $this->rp < $this->cxp || $this->cxp < $this->egreso;
    }

    public function vacio(): bool
    {
        return array_filter($this->toArray(), fn (float $valor): bool => $valor != 0.0) === [];
    }

    /**
     * @return array{inicial: float, adicion: float, reduccion: float, credito: float, contracredito: float, cdp: float, rp: float, cxp: float, egreso: float}
     */
    public function toArray(): array
    {
        return [
            'inicial' => $this->inicial,
            'adicion' => $this->adicion,
            'reduccion' => $this->reduccion,
            'credito' => $this->credito,
            'contracredito' => $this->contracredito,
            'cdp' => $this->cdp,
            'rp' => $this->rp,
            'cxp' => $this->cxp,
            'egreso' => $this->egreso,
        ];
    }

    /**
     * Las columnas y las calculadas, para la pantalla y los reportes.
     *
     * @return array{inicial: float, adicion: float, reduccion: float, credito: float, contracredito: float, definitivo: float, cdp: float, rp: float, cxp: float, egreso: float, saldo: float, saldo_por_comprometer: float, compromisos_en_ejecucion: float, cuentas_por_pagar: float}
     */
    public function completos(): array
    {
        return [
            'inicial' => $this->inicial,
            'adicion' => $this->adicion,
            'reduccion' => $this->reduccion,
            'credito' => $this->credito,
            'contracredito' => $this->contracredito,
            'definitivo' => $this->definitivo(),
            'cdp' => $this->cdp,
            'rp' => $this->rp,
            'cxp' => $this->cxp,
            'egreso' => $this->egreso,
            'saldo' => $this->saldo(),
            'saldo_por_comprometer' => $this->saldoPorComprometer(),
            'compromisos_en_ejecucion' => $this->compromisosEnEjecucion(),
            'cuentas_por_pagar' => $this->cuentasPorPagar(),
        ];
    }
}
