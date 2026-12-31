<?php

declare(strict_types=1);

namespace Modules\Contratacion\ReporteContratos;

/**
 * Un RP de un contrato con lo comprometido, obligado y pagado hasta la fecha
 * de corte, sumado de sus rubros.
 */
final class RpContrato
{
    public float $compromiso = 0.0;

    public float $obligacion = 0.0;

    public float $pago = 0.0;

    /** @var array<string, true> las secciones presupuestales de sus rubros */
    public array $dependencias = [];

    /** @var array<string, array{compromiso: float, obligacion: float, pago: float}> lo de cada fuente de financiación, por su código CUIPO */
    public array $fuentes = [];

    public function __construct(
        public readonly string $vigencia,
        public readonly string $numero,
        public readonly string $cdp,
        public readonly string $fecha,
        public readonly string $documento,
    ) {
    }

    public function sumar(float $compromiso, float $obligacion, float $pago, string $dependencia, string $fuente = ''): void
    {
        $this->compromiso = round($this->compromiso + $compromiso, 2);
        $this->obligacion = round($this->obligacion + $obligacion, 2);
        $this->pago = round($this->pago + $pago, 2);
        $this->dependencias[$dependencia] = true;
        $suya = $this->fuentes[$fuente] ?? ['compromiso' => 0.0, 'obligacion' => 0.0, 'pago' => 0.0];
        $this->fuentes[$fuente] = [
            'compromiso' => round($suya['compromiso'] + $compromiso, 2),
            'obligacion' => round($suya['obligacion'] + $obligacion, 2),
            'pago' => round($suya['pago'] + $pago, 2),
        ];
    }

    /**
     * @return array{vigencia: string, numero: string, cdp: string, fecha: string, documento: string, compromiso: float, obligacion: float, pago: float}
     */
    public function toArray(): array
    {
        return [
            'vigencia' => $this->vigencia,
            'numero' => $this->numero,
            'cdp' => $this->cdp,
            'fecha' => ContratoReportado::mostrar($this->fecha),
            'documento' => $this->documento,
            'compromiso' => $this->compromiso,
            'obligacion' => $this->obligacion,
            'pago' => $this->pago,
        ];
    }
}
