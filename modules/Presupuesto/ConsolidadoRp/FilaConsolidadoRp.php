<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConsolidadoRp;

/**
 * Una fila del reporte de compromisos: un RP en un rubro (y un CPC), con lo
 * comprometido neto de reversiones, lo obligado y lo pagado en el rango.
 * `expedido` es el valor inicial, sin las reversiones.
 */
final readonly class FilaConsolidadoRp
{
    public function __construct(
        public string $rp,
        public string $vigencia,
        public string $cdp,
        public string $fecha,
        public string $rubro,
        public string $descripcion,
        public string $documento,
        public string $tercero,
        public string $objeto,
        public string $contrato,
        public float $expedido,
        public float $compromiso,
        public float $obligacion,
        public float $pago,
        public string $fuente = '',
    ) {
    }

    /** Lo comprometido que no se ha obligado. */
    public function saldo(): float
    {
        return self::redondo($this->compromiso - $this->obligacion);
    }

    /** Lo obligado que no se ha pagado. */
    public function porPagar(): float
    {
        return self::redondo($this->obligacion - $this->pago);
    }

    public function fechaMostrada(): string
    {
        return implode('/', array_reverse(explode('-', substr($this->fecha, 0, 10))));
    }

    /**
     * @return array<string, string|float>
     */
    public function toArray(): array
    {
        return [
            'rp' => $this->rp,
            'vigencia' => $this->vigencia,
            'cdp' => $this->cdp,
            'fecha' => $this->fechaMostrada(),
            'rubro' => $this->rubro,
            'descripcion' => $this->descripcion,
            'documento' => $this->documento,
            'tercero' => $this->tercero,
            'objeto' => $this->objeto,
            'contrato' => $this->contrato,
            'compromiso' => $this->compromiso,
            'obligacion' => $this->obligacion,
            'saldo' => $this->saldo(),
            'pago' => $this->pago,
            'por_pagar' => $this->porPagar(),
        ];
    }

    /** A dos decimales, sin el -0.0 que deja una resta. */
    private static function redondo(float $valor): float
    {
        return round($valor, 2) + 0.0;
    }
}
