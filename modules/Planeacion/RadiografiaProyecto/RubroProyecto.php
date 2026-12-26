<?php

declare(strict_types=1);

namespace Modules\Planeacion\RadiografiaProyecto;

use Modules\Planeacion\CertificadoProyecto\Cupo;
use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;

/**
 * Un recurso del proyecto (dependencia, indicador, fuente y medio de pago) en
 * Planeación y en Presupuesto. Va sin la meta: Presupuesto casi nunca la tiene,
 * y con ella no se podrían comparar.
 */
final readonly class RubroProyecto
{
    /**
     * @param  list<string>  $metas  las del banco: "código - nombre"
     * @param  float|null  $proyectado  lo que tiene en el banco de proyectos; null si no está
     * @param  float  $solicitado  en solicitudes sin certificar ni anular
     * @param  float  $certificado  en certificados vigentes
     * @param  float  $porIncorporar  modificaciones de Planeación que Presupuesto no tiene
     */
    public function __construct(
        public string $dependencia,
        public string $indicador,
        public string $nombreIndicador,
        public string $fuente,
        public string $nombreFuente,
        public string $medioPago,
        public array $metas,
        public ?float $proyectado,
        public ValoresEjecucion $presupuesto,
        public float $solicitado = 0.0,
        public float $certificado = 0.0,
        public float $porIncorporar = 0.0,
    ) {
    }

    public static function llaveDe(string $dependencia, string $indicador, string $fuente, string $medioPago): string
    {
        return implode('|', array_map(trim(...), [$dependencia, $indicador, $fuente, $medioPago]));
    }

    public function llave(): string
    {
        return self::llaveDe($this->dependencia, $this->indicador, $this->fuente, $this->medioPago);
    }

    /** Positiva si el banco tiene más que el presupuesto. */
    public function diferencia(): float
    {
        return round((float) $this->proyectado - $this->presupuesto->definitivo(), 2);
    }

    /** Lo que se puede solicitar, con la misma regla de la solicitud (Cupo). */
    public function disponible(): float
    {
        return round((new Cupo($this->presupuesto->definitivo(), $this->certificado, $this->presupuesto->cdp))->disponible() + $this->porIncorporar, 2);
    }

    public function estaEnElBanco(): bool
    {
        return $this->proyectado !== null;
    }

    /** Nada en ninguno de los dos lados: pasó por el presupuesto y salió completo. */
    public function vacio(): bool
    {
        return ! $this->estaEnElBanco() && $this->presupuesto->definitivo() == 0.0 && $this->presupuesto->cdp == 0.0 && $this->certificado == 0.0 && $this->porIncorporar == 0.0;
    }

    public function nombre(): string
    {
        return "Indicador {$this->indicador}, fuente {$this->fuente} ({$this->medioPago})";
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'llave' => $this->llave(),
            'dependencia' => $this->dependencia,
            'indicador' => $this->indicador,
            'nombre_indicador' => $this->nombreIndicador,
            'fuente' => $this->fuente,
            'nombre_fuente' => $this->nombreFuente,
            'medio_pago' => $this->medioPago,
            'metas' => $this->metas,
            'proyectado' => $this->proyectado,
            'diferencia' => $this->diferencia(),
            'solicitado' => $this->solicitado,
            'certificado' => $this->certificado,
            'por_incorporar' => $this->porIncorporar,
            'disponible' => $this->disponible(),
        ] + $this->presupuesto->completos();
    }
}
