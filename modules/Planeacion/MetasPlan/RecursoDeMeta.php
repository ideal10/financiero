<?php

declare(strict_types=1);

namespace Modules\Planeacion\MetasPlan;

use Modules\Planeacion\RadiografiaProyecto\Radiografia;
use Modules\Planeacion\RadiografiaProyecto\RubroProyecto;

/**
 * Lo que un proyecto tiene y ha ejecutado en una meta con una fuente. Sin meta,
 * el recurso está en Presupuesto y no en el banco de proyectos.
 */
final readonly class RecursoDeMeta
{
    /** Los valores que se suman, en su orden. */
    public const array VALORES = ['banco', 'definitivo', 'certificado', 'cdp', 'rp', 'cxp', 'egreso'];

    /**
     * @param  int  $plan  el del proyecto; 0 si no está en el banco
     * @param  bool  $repartido  si el presupuesto es de varias metas y se repartió entre ellas
     * @param  array{banco: float, definitivo: float, certificado: float, cdp: float, rp: float, cxp: float, egreso: float}  $valores
     */
    public function __construct(
        public Radiografia $proyecto,
        public RubroProyecto $rubro,
        public int $plan,
        public string $responsable,
        public string $meta,
        public bool $repartido,
        public array $valores,
    ) {
    }

    /** La de MetasPlanQuery::metas(). */
    public function llaveMeta(): string
    {
        return MetasPlanQuery::llave($this->plan, $this->rubro->indicador, $this->meta);
    }

    /**
     * @param  list<array<string, float>>  $filas
     * @return array{banco: float, definitivo: float, certificado: float, cdp: float, rp: float, cxp: float, egreso: float}
     */
    public static function sumar(array $filas): array
    {
        $sumas = [];
        foreach (self::VALORES as $campo) {
            $sumas[$campo] = round(array_sum(array_column($filas, $campo)), 2);
        }

        return $sumas;
    }

    /**
     * Lo obligado del presupuesto, como fracción; null sin presupuesto.
     *
     * @param  array<string, float>  $valores  de un recurso o de una suma
     */
    public static function ejecucion(array $valores): ?float
    {
        return self::delPresupuesto($valores, 'cxp');
    }

    /**
     * Cuánto es un valor del presupuesto, como fracción; null sin presupuesto.
     *
     * @param  array<string, float>  $valores  de un recurso o de una suma
     */
    public static function delPresupuesto(array $valores, string $campo): ?float
    {
        return MetaPlan::fraccion($valores[$campo], $valores['definitivo']);
    }

    /**
     * Lo del presupuesto que todavía no tiene RP.
     *
     * @param  array<string, float>  $valores  de un recurso o de una suma
     */
    public static function porComprometer(array $valores): float
    {
        return round($valores['definitivo'] - $valores['rp'], 2);
    }
}
