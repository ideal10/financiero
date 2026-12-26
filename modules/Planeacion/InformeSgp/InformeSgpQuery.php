<?php

declare(strict_types=1);

namespace Modules\Planeacion\InformeSgp;

use Illuminate\Database\Connection;
use Modules\Planeacion\MetasPlan\CatalogoIndicadores;
use Modules\Planeacion\MetasPlan\MetasPlanQuery;
use Modules\Planeacion\MetasPlan\RecursosPorMetaQuery;
use Modules\Planeacion\RadiografiaProyecto\Radiografia;
use Modules\Planeacion\RadiografiaProyecto\RadiografiaQuery;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosQuery;
use Modules\Presupuesto\EjecucionGastos\FiltrosEjecucion;
use Modules\Presupuesto\EjecucionGastos\Movimiento;
use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;
use Modules\Presupuesto\EjecucionIngresos\EjecucionIngresosQuery;
use Modules\Presupuesto\EjecucionIngresos\FiltrosIngresos;
use Modules\Presupuesto\EjecucionIngresos\MovimientoIngreso;
use Modules\Presupuesto\EjecucionIngresos\ValoresIngresos;

/**
 * Lee el informe SGP. El banco y la ejecución de cada proyecto son los de la
 * radiografía (RadiografiaQuery); lo que entró, el de la ejecución de ingresos.
 * Solo cuenta la vigencia actual del gasto, sin reservas ni cuentas por pagar.
 *
 * Reemplaza Modelos/Planeacion/Reportes/InformeSgpModel.php, que listaba todas
 * las metas del plan, con cualquier fuente, y a cada una le ponía el primer
 * proyecto de su programa (ver docs/es/planeacion/informe-sgp.md).
 */
final readonly class InformeSgpQuery
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  string  $hoy  Y-m-d
     */
    public function informe(SgpSearch $search, string $hoy): InformeSgp
    {
        [$desde, $hasta] = ["{$search->vigencia}-01-01", "{$search->vigencia}-12-31"];
        $gastos = (new EjecucionGastosQuery($this->db, []))->movimientos($this->db, new FiltrosEjecucion($desde, $hasta, vigenciaGasto: RadiografiaQuery::VIGENCIA_GASTO));
        $ingresos = (new EjecucionIngresosQuery($this->db, []))->movimientos($this->db, new FiltrosIngresos($desde, $hasta, vigenciaGasto: RadiografiaQuery::VIGENCIA_GASTO));

        return $this->conMovimientos($search, $gastos, $ingresos, $hoy);
    }

    /**
     * El informe con la ejecución ya leída.
     *
     * @param  list<Movimiento>  $gastos
     * @param  list<MovimientoIngreso>  $ingresos
     */
    public function conMovimientos(SgpSearch $search, array $gastos, array $ingresos, string $hoy): InformeSgp
    {
        return new InformeSgp(
            $search,
            $this->lineas((new RadiografiaQuery($this->db))->conEjecucion($gastos, $search->vigencia, $hoy), $search->vigencia),
            $this->fuentes($gastos, $ingresos),
        );
    }

    /**
     * @param  list<Movimiento>  $gastos
     * @param  list<MovimientoIngreso>  $ingresos
     * @return list<FuenteSgp>
     */
    private function fuentes(array $gastos, array $ingresos): array
    {
        $entradas = [];
        foreach ($ingresos as $movimiento) {
            $entradas[trim($movimiento->fuente)] = ($entradas[trim($movimiento->fuente)] ?? new ValoresIngresos())->mas($movimiento->valores());
        }
        $salidas = [];
        foreach ($gastos as $movimiento) {
            $salida = &$salidas[trim($movimiento->fuente)][$movimiento->clase];
            $salida = ($salida ?? new ValoresEjecucion())->con($movimiento->columna, $movimiento->valor);
            unset($salida);
        }
        $nombres = $this->db->table('ccpet_fuentes_cuipo')->pluck('nombre', 'codigo_fuente');

        $orden = array_flip(array_keys(ParticipacionSgp::nombres()));
        $fuentes = [];
        foreach (array_unique([...array_keys($entradas), ...array_keys($salidas)]) as $codigo) {
            $codigo = (string) $codigo;
            $participacion = ParticipacionSgp::deFuente($codigo);
            if ($participacion === null) {
                continue;
            }
            $entrada = $entradas[$codigo] ?? new ValoresIngresos();
            $inversion = $salidas[$codigo][Movimiento::INVERSION] ?? new ValoresEjecucion();
            $funcionamiento = $salidas[$codigo][Movimiento::FUNCIONAMIENTO] ?? new ValoresEjecucion();
            $fuentes[] = new FuenteSgp(
                $codigo,
                (string) $nombres->get($codigo),
                $participacion,
                round($entrada->definitivo(), 2),
                round($entrada->recaudo, 2),
                $inversion->definitivo(),
                $funcionamiento->definitivo(),
                round($inversion->rp + $funcionamiento->rp, 2),
                round($inversion->cxp + $funcionamiento->cxp, 2),
                round($inversion->egreso + $funcionamiento->egreso, 2),
            );
        }
        usort($fuentes, static fn (FuenteSgp $una, FuenteSgp $otra): int => $orden[$una->participacion->value] <=> $orden[$otra->participacion->value] ?: strnatcmp($una->codigo, $otra->codigo));

        return $fuentes;
    }

    /**
     * @param  list<Radiografia>  $proyectos
     * @return list<LineaSgp>
     */
    private function lineas(array $proyectos, string $vigencia): array
    {
        $metas = (new MetasPlanQuery($this->db))->metas();
        $catalogo = new CatalogoIndicadores($this->db);

        $lineas = [];
        foreach ((new RecursosPorMetaQuery($this->db))->de($proyectos, $vigencia) as $recurso) {
            $rubro = $recurso->rubro;
            if (ParticipacionSgp::deFuente($rubro->fuente) === null) {
                continue;
            }
            $meta = $metas[$recurso->llaveMeta()] ?? null;
            $clasificacion = $catalogo->de($rubro->indicador);
            $lineas[] = new LineaSgp(
                $recurso->proyecto->bpin,
                trim($recurso->proyecto->nombre),
                $recurso->responsable,
                $meta->lineas ?? [],
                $clasificacion->sector,
                $clasificacion->nombreSector,
                $clasificacion->programa,
                $clasificacion->nombrePrograma,
                $clasificacion->nombreProducto,
                $rubro->indicador,
                $clasificacion->nombreIndicador,
                $clasificacion->unidad,
                $recurso->meta,
                $meta->nombre ?? '',
                $meta?->lineaBase,
                $meta?->cuatrienio,
                $meta->programado[$vigencia] ?? null,
                $meta?->certificadoEn($vigencia) ?? 0.0,
                $rubro->fuente,
                $rubro->nombreFuente,
                $rubro->medioPago,
                $recurso->repartido,
                $recurso->valores,
            );
        }
        // Las que no tienen línea estratégica, al final.
        $orden = static fn (LineaSgp $linea): array => [array_key_first($linea->lineas) ?? PHP_INT_MAX, $linea->sector, $linea->programa, 'p'.$linea->bpin];
        usort($lineas, static fn (LineaSgp $una, LineaSgp $otra): int => $orden($una) <=> $orden($otra) ?: strnatcmp($una->meta, $otra->meta) ?: strnatcmp($una->fuente, $otra->fuente) ?: strcmp($una->medioPago, $otra->medioPago));

        return $lineas;
    }
}
