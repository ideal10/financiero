<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConsolidadoCdp;

use Illuminate\Database\Connection;
use Modules\Presupuesto\ConsolidadoRp\ConsolidadoRpQuery;
use Modules\Presupuesto\ConsolidadoRp\FiltrosConsolidadoRp;
use Modules\Presupuesto\ConsolidadoRp\LineaRubro;
use Modules\Presupuesto\ConsolidadoRp\RepartoRubros;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;

/**
 * Lee el reporte de disponibilidades: los CDP del rango por rubro, con lo que
 * sus RP comprometieron, obligaron y pagaron en ese mismo rango. Reemplaza
 * Modelos/Presupuesto/Reportes/Otros/ConsolidadoCdpModel.php.
 *
 * Como la legacy (cada punto con su prueba):
 * - una fila por CDP, rubro y CPC, sin los CDP anulados (estado N);
 * - reversiones, RP, órdenes y egresos cuentan por su propia fecha;
 * - el tipo de gasto se compara por el comienzo de la cuenta.
 *
 * Diferencias deliberadas (ver docs/es/presupuesto/consolidado-cdp.md):
 * - suman todos los RP de un CDP en un rubro: la legacy dejaba solo el último;
 * - las reversiones de CDP y de RP sí restan: la legacy no las encontraba;
 * - una orden o un egreso cuenta una vez: la legacy lo duplicaba si su RP
 *   tenía una reversión;
 * - lo comprometido, obligado y pagado sale de ConsolidadoRpQuery::valores(),
 *   con las reglas del reporte de compromisos;
 * - la vigencia identifica al CDP, y la dependencia y la vigencia del gasto se
 *   comparan exactas.
 */
final readonly class ConsolidadoCdpQuery
{
    private ConsolidadoRpQuery $compromisos;

    public function __construct(private Connection $db)
    {
        $this->compromisos = new ConsolidadoRpQuery($db);
    }

    /**
     * Las listas de los filtros, las mismas del reporte de compromisos.
     *
     * @return array{dependencias: list<array{codigo: string, nombre: string}>, tipos: list<array{codigo: string, nombre: string}>, vigencias: list<array{codigo: string, nombre: string}>}
     */
    public function opciones(): array
    {
        return $this->compromisos->opciones();
    }

    public function consolidado(FiltrosConsolidadoRp $filtros): ConsolidadoCdp
    {
        $lineas = $this->lineas($filtros);
        $reversado = $this->reversado($filtros);
        $disponibles = [];
        foreach ($lineas as $llave => $linea) {
            $disponibles[$llave] = round($linea->valor - ($reversado[$llave] ?? 0.0), 2) + 0.0;
        }

        // Lo de los RP, con la llave de su CDP.
        $deRps = $this->compromisos->valores($filtros);
        $porCdp = ['compromiso' => [], 'obligacion' => [], 'pago' => []];
        foreach ($deRps as $valores) {
            $llave = LineaRubro::llave($valores['linea'], (string) $valores['linea']->cdp);
            foreach (array_keys($porCdp) as $campo) {
                $porCdp[$campo][$llave] = ($porCdp[$campo][$llave] ?? 0.0) + $valores[$campo];
            }
        }
        $compromisos = RepartoRubros::repartir($porCdp['compromiso'], $disponibles);
        $obligaciones = RepartoRubros::repartir($porCdp['obligacion'], $compromisos);
        $pagos = RepartoRubros::repartir($porCdp['pago'], $obligaciones);

        $catalogo = new CatalogoRubros($this->db);
        $filas = [];
        foreach ($lineas as $llave => $linea) {
            if (! $filtros->incluye((string) $linea->dependencia, (string) $linea->vigencia_gasto, (string) $linea->cuenta)) {
                continue;
            }
            $rubro = $catalogo->describir(LineaRubro::rubro($linea));
            $filas[] = new FilaConsolidadoCdp(
                (string) $linea->cdp,
                (string) $linea->vigencia,
                (string) $linea->fecha,
                $rubro->nombre('rubro'),
                LineaRubro::texto($rubro->nombre('nombre_rubro')),
                LineaRubro::texto((string) $linea->solicita),
                trim((string) $linea->objeto),
                round($linea->valor, 2),
                $disponibles[$llave],
                $compromisos[$llave],
                $obligaciones[$llave],
                $pagos[$llave],
                trim((string) $linea->fuente),
            );
        }

        return new ConsolidadoCdp($filtros, $filas, $this->compromisos->nombres($filtros), $this->compromisos->pagosSinRp($filtros, $deRps));
    }

    /**
     * Las líneas 201 de los CDP del rango, una por llave con su valor sumado,
     * en el orden del CDP y de sus líneas.
     *
     * @return array<string, object>
     */
    private function lineas(FiltrosConsolidadoRp $filtros): array
    {
        $query = $this->db->table('ccpetcdp_detalle as det')
            ->join('ccpetcdp as cab', fn ($join) => $join->on('cab.consvigencia', '=', 'det.consvigencia')->on('cab.vigencia', '=', 'det.vigencia'))
            ->where('cab.tipo_mov', '201')->where('det.tipo_mov', '201')->where('cab.estado', '!=', 'N')
            ->whereBetween('cab.fecha', [$filtros->fechaInicial, $filtros->fechaFinal])
            ->orderBy('det.vigencia')->orderBy('det.consvigencia')->orderBy('det.id_cdpdetalle')
            ->selectRaw('det.vigencia, det.consvigencia AS cdp, cab.fecha, cab.solicita, cab.objeto, det.cuenta, det.valor, '.LineaRubro::CLASIFICADORES);
        $lineas = [];
        foreach ($query->get() as $linea) {
            $llave = LineaRubro::llave($linea, (string) $linea->cdp);
            $linea->valor = (float) $linea->valor + ($lineas[$llave]->valor ?? 0.0);
            $lineas[$llave] = $linea;
        }

        return $lineas;
    }

    /**
     * Lo reversado (4xx) por llave, de los CDP con una reversión en el rango.
     *
     * @return array<string, float>
     */
    private function reversado(FiltrosConsolidadoRp $filtros): array
    {
        $lineas = $this->db->table('ccpetcdp_detalle as det')
            ->where('det.tipo_mov', 'like', '4%')
            ->whereExists(fn ($cabecera) => $cabecera->from('ccpetcdp as cab')
                ->whereColumn('cab.consvigencia', 'det.consvigencia')->whereColumn('cab.vigencia', 'det.vigencia')
                ->where('cab.tipo_mov', 'like', '4%')->whereBetween('cab.fecha', [$filtros->fechaInicial, $filtros->fechaFinal]))
            ->selectRaw('det.vigencia, det.consvigencia AS cdp, det.cuenta, det.valor, '.LineaRubro::CLASIFICADORES)->get();
        $valores = [];
        foreach ($lineas as $linea) {
            $llave = LineaRubro::llave($linea, (string) $linea->cdp);
            $valores[$llave] = ($valores[$llave] ?? 0.0) + (float) $linea->valor;
        }

        return $valores;
    }
}
