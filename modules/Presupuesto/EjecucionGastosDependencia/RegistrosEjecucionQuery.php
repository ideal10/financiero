<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Expression;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosQuery;
use Modules\Presupuesto\Modificaciones\InvalidModificacion;
use Modules\Presupuesto\Modificaciones\SeccionRed;
use Throwable;

/**
 * Lee lo que necesitan las gráficas de la ejecución por dependencia, una
 * vez por base y con parámetros (EjecucionGastosPttoModel::
 * selectVistasEjecucionGastos() y selectRecaudosPorFuente() de la legacy):
 * - los movimientos de `vw_ejecucion_gastos`: el inicial de las vigencias
 *   de las dos fechas y lo demás del rango (los egresos, además, de esas
 *   vigencias);
 * - el recaudo por mes y fuente de `vw_ejecucion_ingresos`.
 *
 * Diferencias deliberadas: el recaudo es el de la vigencia de la fecha
 * final (la legacy leía siempre 2026); los tipos de gasto eligen
 * funcionamiento o inversión como en la tabla (la legacy dejaba siempre la
 * inversión y, con solo 2.3, también todo funcionamiento); el sector, el
 * programa, el producto, el indicador y la meta filtran la inversión y
 * dejan el funcionamiento, como en la tabla; los nombres de
 * fuentes y cuentas se leen aparte, no unidos a la vista.
 */
final readonly class RegistrosEjecucionQuery
{
    /**
     * @param  list<SeccionRed>  $bases
     */
    public function __construct(private Connection $propia, private array $bases)
    {
    }

    /**
     * @return array{registros: list<RegistroEjecucion>, recaudos: list<array{mes: string, fuente: string, recaudo: float}>, sin_leer: list<string>}
     */
    public function leer(FiltrosDependencia $filtros): array
    {
        $nombresFuentes = (new EjecucionGastosQuery($this->propia, $this->bases))->nombresFuentes();
        $nombresCuentas = $this->nombresCuentas();
        $registros = [];
        $recaudos = [];
        $sinLeer = [];
        foreach ($this->bases as $base) {
            if ($filtros->secciones !== [] && ! in_array($base->codigo, $filtros->secciones, true)) {
                continue;
            }
            try {
                $db = $base->conexion();
            } catch (InvalidModificacion) {
                $sinLeer[] = $base->codigo.' - '.$base->nombre;

                continue;
            }
            foreach ($this->movimientos($db, $filtros) as $fila) {
                $registros[] = RegistroEjecucion::fromRow($fila, $nombresFuentes, $nombresCuentas);
            }
            array_push($recaudos, ...$this->recaudos($db, $filtros));
        }

        return ['registros' => $registros, 'recaudos' => $recaudos, 'sin_leer' => $sinLeer];
    }

    /**
     * @return iterable<object>
     */
    public function movimientos(Connection $db, FiltrosDependencia $filtros): iterable
    {
        $vigencias = $filtros->vigencias();
        $query = $db->table('vw_ejecucion_gastos as V')
            ->where(function (Builder $q) use ($vigencias, $filtros): void {
                $q->where(fn (Builder $inicial) => $inicial->where('V.movimiento', 'INICIAL')->whereIn('V.vigencia', $vigencias))
                    ->orWhere(fn (Builder $resto) => $resto->where('V.movimiento', '!=', 'INICIAL')
                        ->whereBetween('V.fecha', [$filtros->fechaInicial, $filtros->fechaFinal])
                        ->where(fn (Builder $egreso) => $egreso->where('V.movimiento', '!=', 'EGRESO')->orWhereIn('V.vigencia', $vigencias)));
            });
        if ($filtros->vigenciasGasto !== []) {
            $query->whereIn('V.vigencia_gasto', $filtros->vigenciasGasto);
        }
        if ($filtros->dependencias !== []) {
            $query->whereIn('V.seccion_presupuestal', $filtros->dependencias);
        }
        if ($filtros->fuentes !== []) {
            $query->whereIn(new Expression('TRIM(V.fuente)'), $filtros->fuentes);
        }
        if ($filtros->medioPago !== '') {
            $query->where('V.medio_pago', $filtros->medioPago);
        }
        if (! $filtros->leeInversion()) {
            $query->where('V.bpim', '');
        }
        if (! $filtros->leeFuncionamiento()) {
            $query->where('V.bpim', '!=', '');
        } elseif ($filtros->tiposFuncionamiento() !== []) {
            $tipos = $filtros->tiposFuncionamiento();
            $query->where(fn (Builder $q) => $q->where('V.bpim', '!=', '')->orWhereIn(new Expression('SUBSTRING(V.cuenta, 1, 3)'), $tipos));
        }
        $porPrograma = [2 => $filtros->sectores, 4 => $filtros->programas, 7 => $filtros->productos];
        foreach ($porPrograma as $largo => $codigos) {
            if ($codigos !== []) {
                $query->where(fn (Builder $q) => $q->where('V.bpim', '')->orWhereIn(new Expression("SUBSTRING(V.indicador, 1, {$largo})"), $codigos));
            }
        }
        if ($filtros->indicadores !== []) {
            $query->where(fn (Builder $q) => $q->where('V.bpim', '')->orWhereIn('V.indicador', $filtros->indicadores));
        }
        if ($filtros->metas !== []) {
            $query->where(fn (Builder $q) => $q->where('V.bpim', '')->orWhereIn('V.meta', $filtros->metas));
        }

        return $query->groupBy('V.movimiento', 'V.fecha', 'V.vigencia', 'V.cuenta', 'V.bpim', 'V.fuente')
            ->orderBy('V.fecha')->orderBy('V.movimiento')->orderBy('V.vigencia')->orderBy('V.cuenta')->orderBy('V.bpim')->orderBy('V.fuente')
            ->selectRaw('V.movimiento, V.fecha, V.vigencia, V.cuenta, V.bpim, V.fuente, SUM(V.valor) AS valor')
            ->get();
    }

    /**
     * @return list<array{mes: string, fuente: string, recaudo: float}>
     */
    public function recaudos(Connection $db, FiltrosDependencia $filtros): array
    {
        return $db->table('vw_ejecucion_ingresos')
            ->where('tipo_movimiento', 'RECAUDO')
            ->where('vigencia', substr($filtros->fechaFinal, 0, 4))
            ->whereBetween('fecha_movimiento', [$filtros->fechaInicial, $filtros->fechaFinal])
            ->whereNotNull('fuente')->where(new Expression('TRIM(fuente)'), '!=', '')
            ->groupBy(new Expression("DATE_FORMAT(fecha_movimiento, '%Y-%m')"), new Expression('TRIM(fuente)'))
            ->orderBy('mes')
            ->selectRaw("DATE_FORMAT(fecha_movimiento, '%Y-%m') AS mes, TRIM(fuente) AS fuente, SUM(valor) AS recaudo")
            ->get()
            ->map(fn (object $fila): array => ['mes' => (string) $fila->mes, 'fuente' => (string) $fila->fuente, 'recaudo' => (float) $fila->recaudo])
            ->all();
    }

    /**
     * Los nombres de las cuentas de gastos (`cuentasgastosccpetseleccionadas`,
     * la tabla que unía la legacy). Sin la tabla, ninguno.
     *
     * @return array<string, string>
     */
    private function nombresCuentas(): array
    {
        try {
            return $this->propia->table('cuentasgastosccpetseleccionadas')->get(['codigo', 'nombre'])
                ->mapWithKeys(fn (object $fila): array => [trim((string) $fila->codigo) => (string) $fila->nombre])->all();
        } catch (Throwable) {
            return [];
        }
    }
}
