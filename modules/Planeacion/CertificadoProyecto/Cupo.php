<?php

declare(strict_types=1);

namespace Modules\Planeacion\CertificadoProyecto;

/**
 * Lo que queda por certificar de un rubro: su presupuesto definitivo menos lo
 * que ya está comprometido, que es el mayor entre lo certificado y los CDP.
 * No se restan los dos porque un CDP sale de lo certificado, y se toma el
 * mayor porque hay rubros con más CDP que certificados.
 */
final readonly class Cupo
{
    /**
     * @param  float  $certificado  en certificados vigentes
     * @param  float  $cdp  en CDP, sin lo reversado
     * @param  string  $rubro  el que gasta: "bpin|dependencia|llaveRubro()". Dos recursos con el mismo comparten el cupo
     * @param  bool  $sinMeta  si Presupuesto tiene el rubro sin meta, y lo comparten todas las del indicador
     */
    public function __construct(
        public float $definitivo = 0.0,
        public float $certificado = 0.0,
        public float $cdp = 0.0,
        public string $rubro = '',
        public bool $sinMeta = false,
    ) {
    }

    /** Negativo si el rubro ya está certificado por encima de su presupuesto. */
    public function disponible(): float
    {
        return round($this->definitivo - max($this->certificado, $this->cdp), 2);
    }

    public function alcanza(float $valor): bool
    {
        return round($valor, 2) <= $this->disponible();
    }

    /** Si al quitar ese valor lo certificado que queda respalda los CDP expedidos. */
    public function permiteQuitar(float $valor): bool
    {
        return round($this->certificado - $valor, 2) >= round($this->cdp, 2);
    }
}
