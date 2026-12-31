<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConsolidadoRp;

use Modules\Tesoreria\Egreso\PagosSql;
use Modules\Tesoreria\Tercero\TerceroRecord;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;

/**
 * Lee el reporte de compromisos: los RP del rango por rubro, con lo reversado,
 * obligado y pagado en ese mismo rango. Reemplaza selectDatos() de
 * Modelos/Presupuesto/Reportes/Otros/ConsolidadoRpModel.php.
 *
 * Como la legacy (cada punto con su prueba):
 * - una fila por RP, rubro (cuenta, BPIN, indicador, fuente, dependencia,
 *   vigencia del gasto, medio de pago) y CPC, en el orden del RP;
 * - reversiones, órdenes y egresos cuentan por su propia fecha: los
 *   posteriores al rango no restan ni suman;
 * - el tipo de gasto se compara por el comienzo de la cuenta;
 * - un RP cuyo tercero no está en `terceros` sale sin nombre;
 * - el egreso vale las líneas de su orden; el de nómina, lo devengado sin los
 *   tipos SE, PE, DS, RE y FS;
 * - la obligación de nómina es el propio RP de la nómina aprobada.
 *
 * Diferencias deliberadas, con las reglas de la ejecución de gastos (cada una
 * con su prueba; ver docs/es/presupuesto/consolidado-rp.md):
 * - las reversiones sí restan: la legacy las buscaba sin la cuenta y nunca
 *   las encontraba;
 * - los pagos de un rubro con meta sí suman: la legacy los buscaba sin ella;
 * - lo obligado o pagado con un rubro que no es de su RP se reparte entre los
 *   del RP (RepartoRubros), y los egresos que no llevan a un RP con rubros se
 *   avisan (PagoSinRp): la legacy perdía los dos;
 * - la obligación de nómina descuenta lo reversado del RP y cuenta una vez
 *   aunque la nómina se aprobara dos veces; igual su egreso;
 * - un egreso paga el RP de su orden aunque esté grabado con otra vigencia:
 *   la legacy lo perdía;
 * - la vigencia identifica al RP: en un rango de dos años la legacy juntaba
 *   los RP del mismo número;
 * - la dependencia y la vigencia del gasto se comparan exactas (con
 *   `LIKE '16%'` entraba la 160).
 */
final readonly class ConsolidadoRpQuery
{
    private const array DESCUENTOS_NOMINA = ['SE', 'PE', 'DS', 'RE', 'FS'];

    public function __construct(private Connection $db)
    {
    }

    /**
     * Las listas de los filtros, solo con lo activo.
     *
     * @return array{dependencias: list<array{codigo: string, nombre: string}>, tipos: list<array{codigo: string, nombre: string}>, vigencias: list<array{codigo: string, nombre: string}>}
     */
    public function opciones(): array
    {
        $lista = fn (string $sql): array => array_map(
            fn (object $fila): array => ['codigo' => (string) $fila->codigo, 'nombre' => (string) $fila->nombre],
            $this->db->select($sql),
        );

        return [
            'dependencias' => $lista("SELECT id_seccion_presupuestal AS codigo, MAX(nombre) AS nombre FROM pptoseccion_presupuestal WHERE estado = 'S' GROUP BY id_seccion_presupuestal ORDER BY id_seccion_presupuestal"),
            'tipos' => $lista("SELECT inicio_cuenta AS codigo, nombre FROM ccpettipo_gasto WHERE estado = 'S' ORDER BY inicio_cuenta"),
            'vigencias' => $lista('SELECT codigo, nombre FROM ccpet_vigenciadelgasto ORDER BY codigo'),
        ];
    }

    public function consolidado(FiltrosConsolidadoRp $filtros): ConsolidadoRp
    {
        $encabezados = $this->encabezados($filtros);
        $valores = $this->valores($filtros);
        $catalogo = new CatalogoRubros($this->db);

        // El reparto mira todos los rubros del RP; los filtros se aplican después.
        $filas = [];
        foreach ($valores as $llave => ['linea' => $linea, 'compromiso' => $compromiso, 'obligacion' => $obligacion, 'pago' => $pago]) {
            if (! $filtros->incluye((string) $linea->dependencia, (string) $linea->vigencia_gasto, (string) $linea->cuenta)) {
                continue;
            }
            $rp = $encabezados[RepartoRubros::documento($llave)];
            $rubro = $catalogo->describir(LineaRubro::rubro($linea));
            $fila = new FilaConsolidadoRp(
                (string) $linea->rp,
                (string) $linea->vigencia,
                (string) $rp->cdp,
                (string) $rp->fecha,
                $rubro->nombre('rubro'),
                LineaRubro::texto($rubro->nombre('nombre_rubro')),
                (string) $rp->documento,
                LineaRubro::texto((string) $rp->tercero),
                trim((string) $rp->objeto),
                trim((string) $rp->contrato),
                round($linea->valor, 2),
                $compromiso,
                $obligacion,
                $pago,
                trim((string) $linea->fuente),
            );
            if ($filtros->admite($fila)) {
                $filas[] = $fila;
            }
        }

        return new ConsolidadoRp($filtros, $filas, $this->nombres($filtros), $this->pagosSinRp($filtros, $valores));
    }

    /**
     * Lo comprometido, obligado y pagado de cada rubro de los RP del rango, por
     * la llave de LineaRubro. Solo mira las fechas de los filtros. También lo
     * lee el reporte de disponibilidades, para que los dos digan lo mismo.
     *
     * @return array<string, array{linea: object, compromiso: float, obligacion: float, pago: float}>
     */
    public function valores(FiltrosConsolidadoRp $filtros): array
    {
        $lineas = $this->compromisos($filtros);
        $reversado = $this->reversado($filtros);
        $nominas = $this->rpDeNomina();
        $compromisos = [];
        $nomina = [];
        $porOrdenes = [];
        foreach ($lineas as $llave => $linea) {
            $compromisos[$llave] = round($linea->valor - ($reversado[$llave] ?? 0.0), 2) + 0.0;
            $nomina[$llave] = isset($nominas[RepartoRubros::documento($llave)]) ? $compromisos[$llave] : 0.0;
            $porOrdenes[$llave] = $compromisos[$llave] - $nomina[$llave];
        }
        $obligaciones = [];
        foreach (RepartoRubros::repartir($this->ordenes($filtros), $porOrdenes) as $llave => $valor) {
            $obligaciones[$llave] = round($valor + $nomina[$llave], 2);
        }
        $pagado = RepartoRubros::repartir($this->pagos($filtros), $obligaciones);

        $valores = [];
        foreach ($lineas as $llave => $linea) {
            $valores[$llave] = ['linea' => $linea, 'compromiso' => $compromisos[$llave], 'obligacion' => $obligaciones[$llave], 'pago' => $pagado[$llave]];
        }

        return $valores;
    }

    /**
     * Los RP del rango, por "vigencia|número".
     *
     * @return array<string, object>
     */
    private function encabezados(FiltrosConsolidadoRp $filtros): array
    {
        $filas = $this->db->table('ccpetrp as cab')->leftJoin('terceros as t', 't.cedulanit', '=', 'cab.tercero')
            ->where('cab.tipo_mov', '201')->whereBetween('cab.fecha', self::rango($filtros))
            ->selectRaw('cab.vigencia, cab.consvigencia AS rp, cab.idcdp AS cdp, cab.fecha, cab.tercero AS documento, cab.detalle AS objeto, cab.contrato, '.TerceroRecord::nameSql('t').' AS tercero')
            ->get();
        $rps = [];
        foreach ($filas as $fila) {
            $rps[$fila->vigencia.'|'.$fila->rp] ??= $fila;
        }

        return $rps;
    }

    /**
     * Las líneas 201 de los RP del rango, una por llave con su valor sumado,
     * en el orden del RP y de sus líneas.
     *
     * @return array<string, object>
     */
    private function compromisos(FiltrosConsolidadoRp $filtros): array
    {
        $query = $this->db->table('ccpetrp_detalle as det')
            ->join('ccpetrp as cab', fn ($join) => $join->on('cab.consvigencia', '=', 'det.consvigencia')->on('cab.vigencia', '=', 'det.vigencia'))
            ->where('cab.tipo_mov', '201')->where('det.tipo_mov', '201')
            ->whereBetween('cab.fecha', self::rango($filtros));
        $lineas = [];
        foreach ($query->orderBy('det.vigencia')->orderBy('det.consvigencia')->orderBy('det.id_cdpdetalle')
            ->selectRaw('det.vigencia, det.consvigencia AS rp, cab.idcdp AS cdp, det.cuenta, det.valor, '.LineaRubro::CLASIFICADORES)->get() as $linea) {
            $llave = LineaRubro::llave($linea, (string) $linea->rp);
            $linea->valor = (float) $linea->valor + ($lineas[$llave]->valor ?? 0.0);
            $lineas[$llave] = $linea;
        }

        return $lineas;
    }

    /**
     * Lo reversado (4xx) por llave, de los RP con una reversión en el rango.
     * La línea puede ser 402 con cabecera 401, como en la ejecución.
     *
     * @return array<string, float>
     */
    private function reversado(FiltrosConsolidadoRp $filtros): array
    {
        return self::sumar($this->db->table('ccpetrp_detalle as det')
            ->where('det.tipo_mov', 'like', '4%')
            ->whereExists(fn ($cabecera) => $cabecera->from('ccpetrp as cab')
                ->whereColumn('cab.consvigencia', 'det.consvigencia')->whereColumn('cab.vigencia', 'det.vigencia')
                ->where('cab.tipo_mov', 'like', '4%')->whereBetween('cab.fecha', self::rango($filtros)))
            ->selectRaw('det.vigencia, det.consvigencia AS rp, det.cuenta, det.valor, '.LineaRubro::CLASIFICADORES)->get());
    }

    /**
     * Lo obligado por órdenes de pago del rango, sin las anuladas ni las
     * reversadas.
     *
     * @return array<string, float>
     */
    private function ordenes(FiltrosConsolidadoRp $filtros): array
    {
        return self::sumar($this->db->table('tesoordenpago as cab')
            ->join('tesoordenpago_det as det', fn ($join) => $join->on('det.id_orden', '=', 'cab.id_orden')->on('det.vigencia', '=', 'cab.vigencia'))
            ->where('cab.tipo_mov', '201')->whereBetween('cab.fecha', self::rango($filtros))->whereNotIn('cab.estado', ['R', 'N'])
            ->selectRaw('cab.vigencia, cab.id_rp AS rp, det.cuentap AS cuenta, det.valor, '.LineaRubro::CLASIFICADORES)->get());
    }

    /**
     * Las obligaciones del rango que no se han pagado del todo, por
     * "vigencia|RP" y en orden de número, con las mismas órdenes y egresos de
     * ordenes() y pagos(). De una nómina van sus aprobaciones, estén pagadas o
     * no: su obligación es el propio RP.
     *
     * @return array<string, list<ObligacionPendiente>>
     */
    public function obligacionesPendientes(FiltrosConsolidadoRp $filtros): array
    {
        $saldo = 'ROUND(SUM('.PagosSql::pendienteRubro('det', $filtros->fechaInicial, $filtros->fechaFinal).'), 2)';
        $obligaciones = [];
        foreach ($this->db->table('tesoordenpago as cab')
            ->join('tesoordenpago_det as det', fn ($join) => $join->on('det.id_orden', '=', 'cab.id_orden')->on('det.vigencia', '=', 'cab.vigencia'))
            ->where('cab.tipo_mov', '201')->whereBetween('cab.fecha', self::rango($filtros))->whereNotIn('cab.estado', ['R', 'N'])
            ->groupBy('cab.vigencia', 'cab.id_rp', 'cab.id_orden')->havingRaw($saldo.' > 0')->orderBy('cab.id_orden')
            ->selectRaw("cab.vigencia, cab.id_rp AS rp, cab.id_orden, {$saldo} AS saldo")->get() as $orden) {
            $obligaciones[$orden->vigencia.'|'.$orden->rp][] = new ObligacionPendiente((string) $orden->id_orden, (float) $orden->saldo);
        }
        foreach ($this->db->table('humnomina_aprobado')->where('estado', '!=', 'N')->distinct()->orderBy('id_aprob')->get(['vigencia', 'id_rp', 'id_aprob']) as $nomina) {
            $obligaciones[$nomina->vigencia.'|'.$nomina->id_rp][] = new ObligacionPendiente((string) $nomina->id_aprob, null, nomina: true);
        }

        return $obligaciones;
    }

    /**
     * Lo pagado por egresos y egresos de nómina del rango. Solo los egresos
     * 201: la reversión (401) de un egreso trae el estado vacío y no es un pago.
     *
     * @return array<string, float>
     */
    private function pagos(FiltrosConsolidadoRp $filtros): array
    {
        $egresos = $this->db->table('tesoegresos as cab')
            ->join('tesoordenpago as ope', fn ($join) => $join->on('ope.id_orden', '=', 'cab.id_orden')->where('ope.tipo_mov', '201'))
            ->join('tesoordenpago_det as det', fn ($join) => $join->on('det.id_orden', '=', 'ope.id_orden')->on('det.vigencia', '=', 'ope.vigencia'))
            ->where('cab.tipo_mov', '201')->whereBetween('cab.fecha', self::rango($filtros))->whereNotIn('cab.estado', ['R', 'N'])
            ->selectRaw('ope.vigencia, ope.id_rp AS rp, det.cuentap AS cuenta, '.PagosSql::rubro('cab', 'det').' AS valor, '.LineaRubro::CLASIFICADORES)->get();

        $nomina = $this->db->table('tesoegresosnomina as cab')
            ->join('tesoegresosnomina_det as det', 'det.id_egreso', '=', 'cab.id_egreso')
            ->joinSub($this->aprobaciones(), 'nom', fn ($join) => $join->on('nom.id_orden', '=', 'det.id_orden')->whereRaw('nom.version = ABS(cab.version)'))
            ->whereBetween('cab.fecha', self::rango($filtros))
            ->where('cab.estado', 'S')->where('det.estado', 'S')->whereNotIn('det.tipo', self::DESCUENTOS_NOMINA)
            ->selectRaw('nom.vigencia, nom.id_rp AS rp, det.cuentap AS cuenta, det.valordevengado AS valor, det.bpin AS bpim, det.indicador_producto AS indicador,
                det.fuente, det.seccion_presupuestal AS dependencia, det.vigencia_gasto, det.medio_pago, det.productoservicio AS cpc, det.meta')->get();

        return self::sumar($egresos->concat($nomina));
    }

    /**
     * Las nóminas aprobadas y su RP. El egreso de nómina (`version` 0 o 1)
     * apunta a la nómina o, si vino de una solicitud, a su aprobación. Se
     * enlaza por la orden de la línea: hay planillas cuyo encabezado trae otra.
     */
    private function aprobaciones(): Builder
    {
        return $this->db->table('humnomina_aprobado')->where('estado', 'S')->distinct()
            ->selectRaw('vigencia, id_rp, CASE WHEN id_solicitud = 0 THEN id_nom ELSE id_aprob END AS id_orden, CASE WHEN id_solicitud > 0 THEN 1 ELSE 0 END AS version');
    }

    /**
     * Los egresos del rango que no llevan a un RP con rubros. No depende de
     * los demás filtros. Un RP de antes del rango es normal y no se avisa;
     * tampoco el de una vigencia sin ningún RP, anterior al sistema.
     *
     * @param  array<string, mixed>  $valores  los de los RP del rango
     * @return list<PagoSinRp>
     */
    public function pagosSinRp(FiltrosConsolidadoRp $filtros, array $valores): array
    {
        $egresos = $this->db->table('tesoegresos as cab')
            ->join('tesoordenpago as ope', fn ($join) => $join->on('ope.id_orden', '=', 'cab.id_orden')->where('ope.tipo_mov', '201'))
            ->join('tesoordenpago_det as det', fn ($join) => $join->on('det.id_orden', '=', 'ope.id_orden')->on('det.vigencia', '=', 'ope.vigencia'))
            ->where('cab.tipo_mov', '201')->whereBetween('cab.fecha', self::rango($filtros))->whereNotIn('cab.estado', ['R', 'N'])
            ->groupBy('cab.id_egreso', 'cab.fecha', 'cab.concepto', 'ope.vigencia', 'ope.id_rp')->orderBy('cab.id_egreso')
            ->selectRaw('0 AS nomina, cab.id_egreso, cab.fecha, cab.concepto, ope.vigencia, ope.id_rp AS rp, SUM('.PagosSql::rubro('cab', 'det').') AS valor')->get();
        $nomina = $this->db->table('tesoegresosnomina as cab')
            ->join('tesoegresosnomina_det as det', 'det.id_egreso', '=', 'cab.id_egreso')
            ->leftJoinSub($this->aprobaciones(), 'nom', fn ($join) => $join->on('nom.id_orden', '=', 'det.id_orden')->whereRaw('nom.version = ABS(cab.version)'))
            ->whereBetween('cab.fecha', self::rango($filtros))
            ->where('cab.estado', 'S')->where('det.estado', 'S')->whereNotIn('det.tipo', self::DESCUENTOS_NOMINA)
            ->groupBy('cab.id_egreso', 'cab.fecha', 'cab.concepto', 'nom.vigencia', 'nom.id_rp')->orderBy('cab.id_egreso')
            ->selectRaw('1 AS nomina, cab.id_egreso, cab.fecha, cab.concepto, nom.vigencia, nom.id_rp AS rp, SUM(det.valordevengado) AS valor')->get();

        $conRubros = [];
        foreach (array_keys($valores) as $llave) {
            $conRubros[RepartoRubros::documento($llave)] = true;
        }
        $fechas = [];
        $vigencias = [];
        foreach ($this->db->table('ccpetrp')->where('tipo_mov', '201')->get(['vigencia', 'consvigencia', 'fecha']) as $rp) {
            $fechas[$rp->vigencia.'|'.$rp->consvigencia] = (string) $rp->fecha;
            $vigencias[$rp->vigencia] = true;
        }

        $sinRp = [];
        foreach ($egresos->concat($nomina) as $egreso) {
            $documento = $egreso->vigencia.'|'.$egreso->rp;
            $fecha = $fechas[$documento] ?? null;
            $motivo = match (true) {
                isset($conRubros[$documento]) => null,
                $egreso->rp === null => PagoSinRp::SIN_APROBACION,
                $fecha === null => isset($vigencias[$egreso->vigencia]) ? PagoSinRp::SIN_RP : null,
                $fecha >= $filtros->fechaInicial && $fecha <= $filtros->fechaFinal => PagoSinRp::SIN_RUBROS,
                default => null,
            };
            $valor = round((float) $egreso->valor, 2);
            if ($motivo !== null && $valor !== 0.0) {
                $sinRp[] = new PagoSinRp((bool) $egreso->nomina, (string) $egreso->id_egreso, (string) $egreso->fecha, LineaRubro::texto((string) $egreso->concepto), $motivo, $valor);
            }
        }

        return $sinRp;
    }

    /**
     * Los RP de una nómina aprobada no anulada, por "vigencia|número".
     *
     * @return array<string, true>
     */
    private function rpDeNomina(): array
    {
        $rps = [];
        foreach ($this->db->table('humnomina_aprobado')->where('estado', '!=', 'N')->distinct()->get(['vigencia', 'id_rp']) as $fila) {
            $rps[$fila->vigencia.'|'.$fila->id_rp] = true;
        }

        return $rps;
    }

    /**
     * @param  iterable<object>  $lineas
     * @return array<string, float>
     */
    private static function sumar(iterable $lineas): array
    {
        $valores = [];
        foreach ($lineas as $linea) {
            $llave = LineaRubro::llave($linea, (string) $linea->rp);
            $valores[$llave] = ($valores[$llave] ?? 0.0) + (float) $linea->valor;
        }

        return $valores;
    }

    /**
     * Los nombres de los filtros elegidos, por código.
     *
     * @return array{dependencia: array<string, string>, vigencia: array<string, string>, tipo: array<string, string>}
     */
    public function nombres(FiltrosConsolidadoRp $filtros): array
    {
        $opciones = $this->opciones();
        $nombre = static fn (array $lista, array $codigos): array => array_intersect_key(array_column($lista, 'nombre', 'codigo'), array_flip($codigos));

        return [
            'dependencia' => $nombre($opciones['dependencias'], $filtros->dependencias),
            'vigencia' => $nombre($opciones['vigencias'], $filtros->vigenciasGasto),
            'tipo' => $nombre($opciones['tipos'], [$filtros->tipo]),
        ];
    }

    /**
     * @return array{string, string}
     */
    private static function rango(FiltrosConsolidadoRp $filtros): array
    {
        return [$filtros->fechaInicial, $filtros->fechaFinal];
    }
}
