<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ClasificadorIngresos;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Clasificador\RubrosClasificables;
use Modules\Presupuesto\Clasificador\TipoClasificador;
use Modules\Presupuesto\EjecucionGastosDependencia\FiltrosDependencia;
use Modules\Presupuesto\EjecucionIngresos\ArbolEjecucionIngresos;
use Modules\Presupuesto\EjecucionIngresos\CatalogoIngresos;
use Modules\Presupuesto\EjecucionIngresos\EjecucionIngresosQuery;
use Modules\Presupuesto\EjecucionIngresosDependencia\EjecucionIngresosDependenciaQuery;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Modificaciones\SeccionRed;

/**
 * Los rubros de un clasificador de ingresos: los de la ejecución de ingresos
 * por dependencia.
 *
 * Diferencia deliberada: la legacy solo ofrecía los del presupuesto inicial y
 * sus modificaciones de una base; un rubro que solo tenía recaudo no salía.
 */
final class RubrosIngresos extends RubrosClasificables
{
    private readonly CatalogoRubros $rubros;

    private ?CatalogoIngresos $catalogo = null;

    /**
     * @param  list<SeccionRed>  $bases  las bases de la red que entran a la ejecución
     */
    public function __construct(Connection $propia, private readonly array $bases)
    {
        parent::__construct($propia);
        $this->rubros = new CatalogoRubros($propia);
    }

    public function tipo(): TipoClasificador
    {
        return TipoClasificador::Ingresos;
    }

    public function describirCodigo(string $codigo): array
    {
        return ['codigo' => $codigo] + $this->describir(RubroClasificador::desdeCodigo($codigo));
    }

    protected function leer(string $vigencia): array
    {
        $ejecucion = (new EjecucionIngresosDependenciaQuery($this->propia, $this->bases))->ejecucion(new FiltrosDependencia($vigencia.'-01-01', $vigencia.'-12-31'));
        $rubros = [];
        foreach ($ejecucion->bases as $base) {
            foreach ($base->dependencias as $dependencia) {
                foreach ($dependencia->filas as $fila) {
                    if (! $fila->esRubro()) {
                        continue;
                    }
                    $rubro = new RubroClasificador($fila->cuenta, $fila->fuente, $fila->dependencia, $fila->vigenciaGasto, $fila->medioPago);
                    $rubros[$rubro->codigo()] ??= $this->describir($rubro, $dependencia->nombre);
                }
            }
        }

        return ['rubros' => $rubros, 'sin_leer' => $ejecucion->sinLeer];
    }

    /**
     * @return array<string, mixed>
     */
    private function describir(RubroClasificador $rubro, string $nombreDependencia = ''): array
    {
        $catalogo = $this->catalogo ??= (new EjecucionIngresosQuery($this->propia, $this->bases))->catalogo();
        $mayores = array_filter(
            (new ArbolEjecucionIngresos($catalogo))->mayores($rubro->cuenta),
            static fn (string $mayor): bool => $catalogo->cuentas[$mayor]['tipo'] === 'A',
        );

        return [
            'codigo' => $rubro->codigo(),
            'visible' => $rubro->esCompleto() ? $this->rubros->codigoCuenta(new LineaModificacion('', LineaModificacion::INGRESO, '', $rubro->dependencia, $rubro->vigenciaGasto, $rubro->medioPago, $rubro->cuenta, $rubro->fuente, '', '', '', 0.0)) : $rubro->codigo(),
            'completo' => $rubro->esCompleto(),
            'cubierto_por' => $rubro->esCompleto() ? [$rubro->cuentaFuente()] : [],
            'clase' => '',
            'nombre' => trim($catalogo->nombreCuenta($rubro->cuenta)),
            'cuenta' => $rubro->cuenta,
            'bpin' => '',
            'meta' => '',
            'mayores' => $this->anotarMayores(array_values(array_map(static fn (string $mayor): array => [$mayor, $catalogo->nombreCuenta($mayor)], $mayores))),
            'fuente' => $rubro->fuente,
            'nombre_fuente' => trim($catalogo->fuentes[$rubro->fuente] ?? ''),
            'dependencia' => $rubro->dependencia,
            'nombre_dependencia' => $nombreDependencia !== '' ? $nombreDependencia : $this->nombreDependencia($rubro->dependencia),
            'vigencia_gasto' => $rubro->vigenciaGasto,
            'nombre_vigencia' => $this->nombreVigenciaGasto($rubro->vigenciaGasto),
            'medio_pago' => $rubro->medioPago,
        ];
    }
}
