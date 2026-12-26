<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ClasificadorGastos;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Clasificador\RubrosClasificables;
use Modules\Presupuesto\Clasificador\TipoClasificador;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosQuery;
use Modules\Presupuesto\EjecucionGastosDependencia\ArbolDependencia;
use Modules\Presupuesto\EjecucionGastosDependencia\EjecucionDependenciaQuery;
use Modules\Presupuesto\EjecucionGastosDependencia\FiltrosDependencia;
use Modules\Presupuesto\EjecucionGastosDependencia\RubroDependencia;
use Modules\Presupuesto\LiquidacionPresupuesto\ArbolInversion;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\SeccionRed;

/**
 * Los rubros de un clasificador de gastos: los de la ejecución de gastos por
 * dependencia (funcionamiento, deuda, comercialización e inversión). El
 * código y el nombre son los de ese reporte; se guarda RubroDependencia::original(), que entienden
 * todas las ejecuciones de gastos.
 *
 * Los códigos viejos no llevan dependencia, vigencia ni medio: `cuenta-fuente`
 * y `programatico-bpin-fuente`.
 *
 * Diferencia deliberada: la legacy solo ofrecía los del presupuesto inicial y
 * sus modificaciones de la base propia; un rubro que solo tenía ejecución no
 * salía.
 */
final class RubrosGastos extends RubrosClasificables
{
    private ?ArbolDependencia $arbol = null;

    /**
     * @param  list<SeccionRed>  $bases  las bases de la red que entran a la ejecución
     */
    public function __construct(Connection $propia, private readonly array $bases)
    {
        parent::__construct($propia);
    }

    public function tipo(): TipoClasificador
    {
        return TipoClasificador::Gastos;
    }

    public function describirCodigo(string $codigo): array
    {
        $rubro = RubroDependencia::desdeCodigo($codigo);
        if ($rubro !== null) {
            return ['codigo' => $codigo] + $this->describir($rubro);
        }
        $partes = explode('-', $codigo);
        $fuente = count($partes) > 1 ? (string) array_pop($partes) : '';
        $rubro = str_contains($partes[0], '.')
            ? RubroDependencia::funcionamiento(implode('-', $partes), $fuente, '', '', '')
            : RubroDependencia::inversion($partes[0], implode('-', array_slice($partes, 1)), '', $fuente, '', '', '');

        return ['codigo' => $codigo, 'visible' => $codigo, 'completo' => false, 'cubierto_por' => []] + $this->describir($rubro);
    }

    protected function leer(string $vigencia): array
    {
        $ejecucion = (new EjecucionDependenciaQuery($this->propia, $this->bases))->ejecucion(new FiltrosDependencia($vigencia.'-01-01', $vigencia.'-12-31'));
        $rubros = [];
        foreach ($ejecucion->bases as $base) {
            foreach ($base->dependencias as $dependencia) {
                foreach ($dependencia->filas as $fila) {
                    if ($fila->rubro === null) {
                        continue;
                    }
                    $codigo = $fila->rubro->original();
                    $rubros[$codigo] ??= ['visible' => $fila->codigo, 'nombre' => trim($fila->nombre), 'nombre_dependencia' => $dependencia->nombre] + $this->describir($fila->rubro);
                }
            }
        }

        return ['rubros' => $rubros, 'sin_leer' => $ejecucion->sinLeer];
    }

    /**
     * @return array<string, mixed>
     */
    private function describir(RubroDependencia $rubro): array
    {
        $arbol = $this->arbol ??= $this->arbol();
        $fila = $arbol->describir($rubro);
        $mayores = $this->anotarMayores($arbol->mayores($rubro));
        $esInversion = $rubro->clase === RubroDependencia::INVERSION;

        return [
            'codigo' => $rubro->original(),
            'visible' => $fila->codigo,
            'completo' => true,
            'cubierto_por' => $esInversion
                ? [...($rubro->meta === '' ? [] : [$rubro->sinMeta()->original()]), "{$rubro->programatico}-{$rubro->bpim}-{$rubro->fuente}"]
                : ["{$rubro->cuenta}-{$rubro->fuente}", $rubro->cuenta],
            'clase' => $rubro->clase,
            'nombre' => trim($fila->nombre),
            'cuenta' => $esInversion ? (string) end($mayores) : $rubro->cuenta,
            'bpin' => $rubro->bpim,
            'meta' => $rubro->meta,
            'mayores' => $mayores,
            'fuente' => $rubro->fuente,
            'nombre_fuente' => trim($fila->nombreFuente),
            'dependencia' => $rubro->dependencia,
            'nombre_dependencia' => $this->nombreDependencia($rubro->dependencia),
            'vigencia_gasto' => $rubro->vigenciaGasto,
            'nombre_vigencia' => $this->nombreVigenciaGasto($rubro->vigenciaGasto),
            'medio_pago' => $rubro->medioPago,
        ];
    }

    private function arbol(): ArbolDependencia
    {
        $gastos = new EjecucionGastosQuery($this->propia, $this->bases);
        $rubros = new CatalogoRubros($this->propia);

        return new ArbolDependencia($gastos->catalogo($gastos->proyectos($this->propia, $this->vigencias() ?: [''])), $rubros, ArbolInversion::desde($this->propia, $rubros));
    }
}
