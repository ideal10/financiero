<?php

declare(strict_types=1);

namespace Modules\Planeacion\RadiografiaProyecto;

use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;

/**
 * Un proyecto (un BPIN) en una vigencia: lo que tiene en Planeación, su
 * presupuesto y ejecución, y lo que no cuadra entre los dos.
 */
final readonly class Radiografia
{
    /**
     * @param  int  $id  el del banco de proyectos; 0 si no está
     * @param  list<RubroProyecto>  $rubros
     * @param  list<SolicitudDelProyecto>  $solicitudes
     * @param  list<ModificacionRubro>  $modificaciones  sin las de actos anulados
     */
    public function __construct(
        public int $id,
        public string $bpin,
        public string $nombre,
        public string $programa,
        public bool $activo,
        public bool $inscrito,
        public string $vigencia,
        public array $rubros,
        public array $solicitudes = [],
        public array $modificaciones = [],
    ) {
    }

    /** El código de "2409 - Seguridad vial"; vacío si no tiene programa. */
    public function codigoPrograma(): string
    {
        return explode(' - ', $this->programa, 2)[0];
    }

    public function presupuesto(): ValoresEjecucion
    {
        return array_reduce($this->rubros, static fn (ValoresEjecucion $suma, RubroProyecto $rubro): ValoresEjecucion => $suma->mas($rubro->presupuesto), new ValoresEjecucion());
    }

    public function proyectado(): float
    {
        return $this->sumar(static fn (RubroProyecto $rubro): float => (float) $rubro->proyectado);
    }

    public function certificado(): float
    {
        return $this->sumar(static fn (RubroProyecto $rubro): float => $rubro->certificado);
    }

    public function solicitado(): float
    {
        return $this->sumar(static fn (RubroProyecto $rubro): float => $rubro->solicitado);
    }

    public function porIncorporar(): float
    {
        return $this->sumar(static fn (RubroProyecto $rubro): float => $rubro->porIncorporar);
    }

    /** Lo que se puede solicitar: solo los recursos del banco, sin restar los que ya se pasaron. */
    public function disponible(): float
    {
        return $this->sumar(static fn (RubroProyecto $rubro): float => $rubro->estaEnElBanco() ? max(0.0, $rubro->disponible()) : 0.0);
    }

    /** Lo que tienen de más unos recursos no tapa lo que les falta a otros. */
    public function descuadre(): float
    {
        return $this->sumar(static fn (RubroProyecto $rubro): float => abs($rubro->diferencia()));
    }

    /**
     * @return list<Hallazgo>
     */
    public function hallazgos(): array
    {
        return (new Diagnostico($this))->hallazgos();
    }

    /**
     * @return array<string, float>
     */
    public function totales(): array
    {
        return [
            'proyectado' => $this->proyectado(),
            'diferencia' => round($this->proyectado() - $this->presupuesto()->definitivo(), 2),
            'descuadre' => $this->descuadre(),
            'solicitado' => $this->solicitado(),
            'certificado' => $this->certificado(),
            'por_incorporar' => $this->porIncorporar(),
            'disponible' => $this->disponible(),
        ] + $this->presupuesto()->completos();
    }

    /** @param  callable(RubroProyecto): float  $valor */
    private function sumar(callable $valor): float
    {
        return round(array_sum(array_map($valor, $this->rubros)), 2);
    }
}
