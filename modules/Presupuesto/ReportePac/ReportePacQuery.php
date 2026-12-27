<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ReportePac;

use Illuminate\Database\Connection;
use Modules\Presupuesto\EjecucionGastosDependencia\MesesEjecucion;
use Modules\Presupuesto\EjecucionIngresos\EjecucionIngresosQuery;
use Modules\Presupuesto\EjecucionIngresos\FiltrosIngresos;
use Modules\Tesoreria\Egreso\PagosSql;

/**
 * Lee el reporte PAC: lo recaudado y lo pagado por fuente y mes. Reemplaza
 * presupuesto_ccpet/reporte_pac/ccp-reportepac_model.php.
 *
 * - Recaudos: los de la ejecución de ingresos (EjecucionIngresosQuery), un
 *   mes a la vez.
 * - Pagos, con las reglas de la ejecución de gastos: los egresos no anulados
 *   ni reversados, por el valor de su orden, y los de nómina por lo
 *   devengado, sin los tipos SE, PE, DS, RE y FS.
 *
 * Como en la legacy, el pago de una orden de otra vigencia no entra.
 *
 * Diferencias deliberadas, para que cuadre con las dos ejecuciones (cada una
 * con su prueba; ver docs/es/presupuesto/reporte-pac.md):
 * - los recaudos y la nómina también se leen solo de la vigencia de su fecha;
 * - la nómina de inversión sin BPIN sí es un pago;
 * - lo que no tiene fuente sale en su propia fila, y no se omite;
 * - la vigencia de la orden se compara con el año del egreso, no con los de
 *   las fechas del filtro;
 * - las fuentes se comparan exactas: por el comienzo del código, una fuente
 *   con sufijo (`1.2.3.2.03_01`) duplicaba a la otra.
 */
final readonly class ReportePacQuery
{
    public const string SIN_FUENTE = 'Sin fuente registrada';

    private const array DESCUENTOS_NOMINA = ['SE', 'PE', 'DS', 'RE', 'FS'];

    private const array CUENTAS_GASTO = ['2.1', '2.2', '2.3', '2.4'];

    private EjecucionIngresosQuery $ingresos;

    public function __construct(private Connection $db)
    {
        $this->ingresos = new EjecucionIngresosQuery($db, []);
    }

    /**
     * Las listas de los filtros: todas las vigencias del gasto y todas las
     * fuentes CUIPO.
     *
     * @return array{vigencias_gasto: list<array{codigo: string, nombre: string}>, fuentes: list<array{codigo: string, nombre: string}>}
     */
    public function opciones(): array
    {
        $fuentes = $this->ingresos->nombresFuentes();
        ksort($fuentes, SORT_STRING);
        $lista = static fn (array $nombres): array => array_map(
            static fn (string $codigo, string $nombre): array => ['codigo' => $codigo, 'nombre' => $nombre],
            array_map(strval(...), array_keys($nombres)),
            array_values($nombres),
        );

        return ['vigencias_gasto' => $lista($this->vigencias()), 'fuentes' => $lista($fuentes)];
    }

    public function reporte(FiltrosReportePac $filtros): ReportePac
    {
        $recaudos = $this->recaudos($filtros);
        $pagos = $this->pagos($filtros);
        $nombres = $this->ingresos->nombresFuentes();

        $codigos = array_map(strval(...), array_keys($recaudos + $pagos));
        sort($codigos, SORT_STRING);
        // Lo que no tiene fuente, al final.
        usort($codigos, fn (string $a, string $b): int => ($a === '') <=> ($b === ''));
        $filas = array_map(fn (string $fuente): FilaPac => new FilaPac(
            $fuente,
            $fuente === '' ? self::SIN_FUENTE : ($nombres[$fuente] ?? ''),
            $recaudos[$fuente] ?? [],
            $pagos[$fuente] ?? [],
        ), $codigos);

        return new ReportePac($filtros, $filas, $this->vigencias());
    }

    /**
     * @return array<string, array<string, float>>  por fuente y mes
     */
    private function recaudos(FiltrosReportePac $filtros): array
    {
        $lineas = [];
        foreach (MesesEjecucion::entre($filtros->fechaInicial, $filtros->fechaFinal) as $mes) {
            $delMes = new FiltrosIngresos($mes['fecha_inicial'], $mes['fecha_final'], fuentes: $filtros->fuentes, vigenciasGasto: $filtros->vigenciasGasto);
            foreach ($this->ingresos->movimientos($this->db, $delMes) as $movimiento) {
                if ($movimiento->columna === 'recaudo') {
                    $lineas[] = (object) ['fuente' => $movimiento->fuente, 'mes' => $mes['mes'], 'valor' => $movimiento->valor];
                }
            }
        }

        return self::sumar($lineas);
    }

    /**
     * @return array<string, array<string, float>>  por fuente y mes
     */
    private function pagos(FiltrosReportePac $filtros): array
    {
        $rango = [$filtros->fechaInicial, $filtros->fechaFinal];
        $egresos = $this->db->table('tesoegresos as cab')->join('tesoordenpago_det as det', 'det.id_orden', '=', 'cab.id_orden')
            ->whereBetween('cab.fecha', $rango)->whereNotIn('cab.estado', ['N', 'R'])
            ->whereRaw('det.vigencia = YEAR(cab.fecha)')
            ->when($filtros->vigenciasGasto !== [], fn ($query) => $query->whereIn('det.codigo_vigenciag', $filtros->vigenciasGasto))
            ->when($filtros->fuentes !== [], fn ($query) => $query->whereIn('det.fuente', $filtros->fuentes))
            ->groupByRaw("det.fuente, DATE_FORMAT(cab.fecha, '%Y-%m')")
            ->selectRaw("det.fuente, DATE_FORMAT(cab.fecha, '%Y-%m') AS mes, SUM(".PagosSql::rubro('cab', 'det').') AS valor')->get();
        $nomina = $this->db->table('tesoegresosnomina as cab')->join('tesoegresosnomina_det as det', 'det.id_egreso', '=', 'cab.id_egreso')
            ->whereBetween('cab.fecha', $rango)->where('cab.estado', 'S')
            ->whereRaw('cab.vigencia = YEAR(cab.fecha)')
            ->whereNotIn('det.tipo', self::DESCUENTOS_NOMINA)
            ->whereIn($this->db->raw('SUBSTRING(det.cuentap, 1, 3)'), self::CUENTAS_GASTO)
            ->when($filtros->vigenciasGasto !== [], fn ($query) => $query->whereIn('det.vigencia_gasto', $filtros->vigenciasGasto))
            ->when($filtros->fuentes !== [], fn ($query) => $query->whereIn('det.fuente', $filtros->fuentes))
            ->groupByRaw("det.fuente, DATE_FORMAT(cab.fecha, '%Y-%m')")
            ->selectRaw("det.fuente, DATE_FORMAT(cab.fecha, '%Y-%m') AS mes, SUM(det.valordevengado) AS valor")->get();

        return self::sumar($egresos->concat($nomina));
    }

    /**
     * Suma por fuente y mes, sin lo que queda en cero.
     *
     * @param  iterable<object{fuente: ?string, mes: string, valor: mixed}>  $lineas
     * @return array<string, array<string, float>>
     */
    private static function sumar(iterable $lineas): array
    {
        $sumas = [];
        foreach ($lineas as $linea) {
            $fuente = trim((string) $linea->fuente);
            $sumas[$fuente][$linea->mes] = ($sumas[$fuente][$linea->mes] ?? 0.0) + (float) $linea->valor;
        }
        $valores = [];
        foreach ($sumas as $fuente => $meses) {
            ksort($meses);
            $meses = array_filter(array_map(fn (float $valor): float => round($valor, 2), $meses), fn (float $valor): bool => $valor !== 0.0);
            if ($meses !== []) {
                $valores[$fuente] = $meses;
            }
        }

        return $valores;
    }

    /**
     * @return array<string, string>  el nombre de cada vigencia del gasto
     */
    private function vigencias(): array
    {
        return $this->db->table('ccpet_vigenciadelgasto')->orderBy('codigo')->pluck('nombre', 'codigo')->all();
    }
}
