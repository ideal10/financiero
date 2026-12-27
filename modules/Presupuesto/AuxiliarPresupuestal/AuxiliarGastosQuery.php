<?php

declare(strict_types=1);

namespace Modules\Presupuesto\AuxiliarPresupuestal;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Tesoreria\Egreso\PagosSql;

/**
 * El auxiliar de un rubro de gastos (funcionamiento, servicio de la deuda o
 * inversión) en la base propia. Reemplaza AuxiliarGastosModel con sus mismas
 * lecturas y en su mismo orden: inicial, adiciones, reducciones, créditos,
 * contracréditos, Definitivo, disponibilidades, compromisos, obligaciones
 * (órdenes de pago y nómina), egresos (de órdenes y de nómina) y el saldo
 * (definitivo menos disponibilidades).
 *
 * Se conserva de la legacy, cada una con su prueba:
 * - la cuenta, el BPIN, el indicador y la meta se comparan por el comienzo
 *   (`LIKE 'cuenta%'`); en inversión la cuenta no filtra;
 * - el inicial de funcionamiento compara la cuenta exacta; el de inversión
 *   no filtra por dependencia y toma también las líneas con meta 0;
 * - adiciones, reducciones y traslados de actos no anulados, por fecha, sin
 *   mirar la vigencia; los traslados no filtran el tipo de cuenta;
 * - las órdenes de pago, sin las anuladas ni reversadas; los egresos, con el
 *   valor de la línea de la orden;
 * - la nómina, por la fecha de la aprobación, de los RP activos.
 *
 * Diferencias deliberadas (docs/es/presupuesto/auxiliar-presupuestal.md):
 * - disponibilidades, compromisos, órdenes y egresos van en una fila por
 *   documento (la legacy, una por línea); cada documento resta sus
 *   reversiones del rango una vez, con los mismos filtros del rubro (la
 *   legacy las restaba en cada línea, y en el compromiso comparaba la cuenta
 *   y el BPIN exactos, así que en inversión no restaba nada); la reversión
 *   de un documento de antes del rango sale con su valor negativo, como suma
 *   en la ejecución;
 * - la obligación de nómina es lo del rubro en el RP de la nómina (la legacy
 *   sumaba el valor de todo el RP);
 * - el inicial suma las vigencias de las dos fechas (la legacy tomaba una
 *   sola, y en inversión ninguna si eran distintas) y, sin meta, no filtra
 *   por meta.
 */
final readonly class AuxiliarGastosQuery
{
    public function __construct(private Connection $db, private TercerosAuxiliar $terceros)
    {
    }

    /**
     * @param  array<string, string>  $descripcion  el código y los nombres del rubro
     */
    public function auxiliar(FiltrosAuxiliar $filtros, array $descripcion = []): AuxiliarPresupuestal
    {
        $inicial = $this->inicial($filtros);
        $modificaciones = new ModificacionesAuxiliar($this->db);
        $adiciones = $modificaciones->adiciones($filtros, 'G');
        $reducciones = $modificaciones->reducciones($filtros, 'G');
        $creditos = $modificaciones->traslados($filtros, 'C');
        $contracreditos = $modificaciones->traslados($filtros, 'R');
        $disponibilidades = $this->disponibilidades($filtros);
        $compromisos = $this->compromisos($filtros);
        $ordenes = $this->ordenes($filtros);
        $nomina = $this->nomina($filtros);
        $egresos = $this->egresos($filtros);
        $egresosNomina = $this->egresosNomina($filtros);

        $suma = static fn (array $filas): float => round(array_sum(array_map(fn (FilaAuxiliar $fila): float => $fila->valor, $filas)), 2);
        $definitivo = $inicial->valor + $suma($adiciones) - $suma($reducciones) + $suma($creditos) - $suma($contracreditos);
        $obligaciones = $suma($ordenes) + $suma($nomina);
        $pagos = $suma($egresos) + $suma($egresosNomina);
        $saldo = $definitivo - $suma($disponibilidades);

        $filas = [
            $inicial,
            ...$adiciones, FilaAuxiliar::total('Total adición', $suma($adiciones)),
            ...$reducciones, FilaAuxiliar::total('Total reducción', $suma($reducciones)),
            ...$creditos, FilaAuxiliar::total('Total creditos', $suma($creditos)),
            ...$contracreditos, FilaAuxiliar::total('Total contra creditos', $suma($contracreditos)),
            FilaAuxiliar::total('Definitivo', $definitivo),
            ...$disponibilidades, FilaAuxiliar::total('Total disponibilidad', $suma($disponibilidades)),
            ...$compromisos, FilaAuxiliar::total('Total compromisos', $suma($compromisos)),
            ...$ordenes, ...$nomina, FilaAuxiliar::total('Total obligaciones', $obligaciones),
            ...$egresos, ...$egresosNomina, FilaAuxiliar::total('Total egresos', $pagos),
            FilaAuxiliar::total('Total saldo', $saldo),
        ];

        return new AuxiliarPresupuestal($filtros, $filas, [
            ['etiqueta' => 'Definitivo', 'valor' => round($definitivo, 2)],
            ['etiqueta' => 'Disponibilidad', 'valor' => $suma($disponibilidades)],
            ['etiqueta' => 'Compromisos', 'valor' => $suma($compromisos)],
            ['etiqueta' => 'Obligaciones', 'valor' => round($obligaciones, 2)],
            ['etiqueta' => 'Egresos', 'valor' => round($pagos, 2)],
            ['etiqueta' => 'Saldo', 'valor' => round($saldo, 2)],
        ], $descripcion);
    }

    /**
     * El presupuesto inicial: de `ccpetinicialgastosfun` en funcionamiento,
     * de los proyectos (CSF más SSF) en inversión.
     */
    public function inicial(FiltrosAuxiliar $filtros): FilaAuxiliar
    {
        $rubro = $filtros->rubro;
        if ($rubro->esInversion()) {
            $query = $this->db->table('ccpproyectospresupuesto as TB1')->join('ccpproyectospresupuesto_presupuesto as TB2', 'TB2.codproyecto', '=', 'TB1.id')
                ->where('TB1.codigo', $rubro->bpin)->whereIn('TB1.vigencia', $filtros->vigencias())
                ->where('TB2.id_fuente', $rubro->fuente)->where('TB2.medio_pago', $rubro->medioPago)
                ->where('TB2.indicador_producto', $rubro->indicador)->where('TB2.vigencia_gasto', $rubro->vigenciaGasto);
            if ($rubro->meta !== '') {
                $query->where(fn (Builder $q) => $q->where('TB2.metas', $rubro->meta)->orWhere('TB2.metas', '0')->orWhere('TB2.metas', ''));
            }
            $fila = $query->selectRaw('COALESCE(SUM(TB2.valorcsf), 0) + COALESCE(SUM(TB2.valorssf), 0) AS valor, GROUP_CONCAT(DISTINCT TB1.vigencia ORDER BY TB1.vigencia) AS vigencia')->first();
        } else {
            $fila = $this->db->table('ccpetinicialgastosfun')->where('cuenta', $rubro->cuenta)
                ->where('seccion_presupuestal', $rubro->dependencia)->where('vigencia_gasto', $rubro->vigenciaGasto)
                ->where('medio_pago', $rubro->medioPago)->where('fuente', $rubro->fuente)->whereIn('vigencia', $filtros->vigencias())
                ->selectRaw('COALESCE(SUM(valor), 0) AS valor, GROUP_CONCAT(DISTINCT vigencia ORDER BY vigencia) AS vigencia')->first();
        }

        return new FilaAuxiliar(FilaAuxiliar::DOCUMENTO, 'Presupuesto inicial', round((float) ($fila->valor ?? 0), 2), fecha: (string) ($fila->vigencia ?? ''));
    }

    /**
     * Las disponibilidades del rango: lo del rubro en cada una (201) menos
     * sus reversiones (4xx) del rango. Sin tercero, la legacy buscaba al que
     * solicita por su nombre.
     *
     * @return list<FilaAuxiliar>
     */
    public function disponibilidades(FiltrosAuxiliar $filtros): array
    {
        $filas = $this->documentosPresupuestales($filtros, 'ccpetcdp', 'ccpetcdp_detalle', ['H.solicita AS tercero', 'H.objeto']);

        return array_map(fn (object $fila): FilaAuxiliar => new FilaAuxiliar(
            FilaAuxiliar::DOCUMENTO,
            'Disponibilidad',
            round((float) $fila->valor, 2),
            (string) $fila->consvigencia,
            $this->terceros->porNombre((string) ($fila->tercero ?? '')),
            (string) ($fila->objeto ?? ''),
            (string) ($fila->fecha ?? ''),
            ($fila->estado ?? '') === 'N' ? 'Anulado' : 'Activo',
            'presupuesto/procesos/cdp/ver/'.$fila->consvigencia.'?vigencia='.$fila->vigencia,
        ), $filas);
    }

    /**
     * Los compromisos (registros presupuestales) del rango, como las
     * disponibilidades.
     *
     * @return list<FilaAuxiliar>
     */
    public function compromisos(FiltrosAuxiliar $filtros): array
    {
        $filas = $this->documentosPresupuestales($filtros, 'ccpetrp', 'ccpetrp_detalle', ['H.tercero', 'H.detalle AS objeto']);
        $terceros = $this->terceros->nombres(array_map(fn (object $fila): string => (string) ($fila->tercero ?? ''), $filas));

        return array_map(fn (object $fila): FilaAuxiliar => new FilaAuxiliar(
            FilaAuxiliar::DOCUMENTO,
            'Compromisos',
            round((float) $fila->valor, 2),
            (string) $fila->consvigencia,
            $terceros[trim((string) ($fila->tercero ?? ''))] ?? '',
            (string) ($fila->objeto ?? ''),
            (string) ($fila->fecha ?? ''),
            ($fila->estado ?? '') === 'N' ? 'Anulado' : 'Activo',
            'presupuesto/procesos/registro-presupuestal/ver/'.$fila->consvigencia.'?vigencia='.$fila->vigencia,
        ), $filas);
    }

    /**
     * Las órdenes de pago del rango, sin las anuladas ni reversadas.
     *
     * @return list<FilaAuxiliar>
     */
    public function ordenes(FiltrosAuxiliar $filtros): array
    {
        $query = $this->db->table('tesoordenpago_det as DET')->join('tesoordenpago as CAB', 'CAB.id_orden', '=', 'DET.id_orden')
            ->whereBetween('CAB.fecha', [$filtros->fechaInicial, $filtros->fechaFinal])->whereIn('DET.vigencia', $filtros->vigencias())
            ->whereNotIn('CAB.estado', ['R', 'N']);
        self::filtrar($query, $filtros->rubro, ['cuenta' => 'DET.cuentap', 'seccion' => 'DET.seccion_presupuestal', 'medio' => 'DET.medio_pago', 'vigencia_gasto' => 'DET.codigo_vigenciag', 'fuente' => 'DET.fuente', 'bpin' => 'DET.bpim', 'indicador' => 'DET.indicador_producto', 'meta' => 'DET.meta']);
        $filas = $query->groupBy('CAB.id_orden')->orderBy('CAB.fecha')->orderBy('CAB.id_orden')
            ->selectRaw('CAB.id_orden, MIN(CAB.fecha) AS fecha, MIN(CAB.tercero) AS tercero, MIN(CAB.conceptorden) AS objeto, SUM(DET.valor) AS valor')->get()->all();
        $terceros = $this->terceros->nombres(array_map(fn (object $fila): string => (string) $fila->tercero, $filas));

        return array_map(fn (object $fila): FilaAuxiliar => new FilaAuxiliar(
            FilaAuxiliar::DOCUMENTO,
            'Obligacion',
            round((float) $fila->valor, 2),
            (string) $fila->id_orden,
            $terceros[trim((string) $fila->tercero)] ?? '',
            (string) $fila->objeto,
            (string) $fila->fecha,
            'Activo',
            'teso-egresoverccpet.php?idop='.$fila->id_orden,
        ), $filas);
    }

    /**
     * Las obligaciones de nómina: las nóminas aprobadas (no anuladas) del
     * rango, por la fecha de la aprobación, con lo del rubro en su RP activo.
     *
     * @return list<FilaAuxiliar>
     */
    public function nomina(FiltrosAuxiliar $filtros): array
    {
        $query = $this->db->table('humnomina_aprobado as HN')
            ->join('ccpetrp as CAB', fn ($join) => $join->on('CAB.vigencia', '=', 'HN.vigencia')->on('CAB.consvigencia', '=', 'HN.id_rp'))
            ->join('ccpetrp_detalle as det', fn ($join) => $join->on('det.vigencia', '=', 'CAB.vigencia')->on('det.consvigencia', '=', 'CAB.consvigencia'))
            ->where('HN.estado', '!=', 'N')->where('CAB.tipo_mov', '201')->where('det.tipo_mov', '201')->where('CAB.estado', 'S')
            ->whereBetween('HN.fecha', [$filtros->fechaInicial, $filtros->fechaFinal]);
        self::filtrar($query, $filtros->rubro, ['cuenta' => 'det.cuenta', 'seccion' => 'det.seccion_presupuestal', 'medio' => 'det.medio_pago', 'vigencia_gasto' => 'det.codigo_vigenciag', 'fuente' => 'det.fuente', 'bpin' => 'det.bpim', 'indicador' => 'det.indicador_producto', 'meta' => 'det.meta']);
        $filas = $query->groupBy('HN.id_aprob')->orderBy('HN.id_aprob')
            ->selectRaw('HN.id_aprob, MIN(HN.fecha) AS fecha, MIN(HN.tercero) AS tercero, SUM(det.valor) AS valor')->get()->all();
        $terceros = $this->terceros->nombres(array_map(fn (object $fila): string => (string) $fila->tercero, $filas));

        return array_map(fn (object $fila): FilaAuxiliar => new FilaAuxiliar(
            FilaAuxiliar::DOCUMENTO,
            'Obligacion nomina',
            round((float) $fila->valor, 2),
            (string) $fila->id_aprob,
            $terceros[trim((string) $fila->tercero)] ?? '',
            fecha: (string) $fila->fecha,
            estado: 'Activo',
            enlace: 'gestion-humana/procesos/nomina/aprobar/ver/'.$fila->id_aprob,
        ), $filas);
    }

    /**
     * Los egresos del rango (no anulados ni reversados), con lo que pagaron de
     * las líneas de su orden de pago.
     *
     * @return list<FilaAuxiliar>
     */
    public function egresos(FiltrosAuxiliar $filtros): array
    {
        $query = $this->db->table('tesoordenpago_det as TD')->join('tesoegresos as TE', 'TE.id_orden', '=', 'TD.id_orden')
            ->whereIn('TD.vigencia', $filtros->vigencias())->whereBetween('TE.fecha', [$filtros->fechaInicial, $filtros->fechaFinal])
            ->whereNotIn('TE.estado', ['N', 'R']);
        self::filtrar($query, $filtros->rubro, ['cuenta' => 'TD.cuentap', 'seccion' => 'TD.seccion_presupuestal', 'medio' => 'TD.medio_pago', 'vigencia_gasto' => 'TD.codigo_vigenciag', 'fuente' => 'TD.fuente', 'bpin' => 'TD.bpim', 'indicador' => 'TD.indicador_producto', 'meta' => 'TD.meta']);
        $filas = $query->groupBy('TE.id_egreso')->orderBy('TE.fecha')->orderBy('TE.id_egreso')
            ->selectRaw('TE.id_egreso, MIN(TE.fecha) AS fecha, MIN(TE.tercero) AS tercero, MIN(TE.concepto) AS objeto, SUM('.PagosSql::rubro('TE', 'TD').') AS valor')->get()->all();
        $terceros = $this->terceros->nombres(array_map(fn (object $fila): string => (string) $fila->tercero, $filas));

        return array_map(fn (object $fila): FilaAuxiliar => new FilaAuxiliar(
            FilaAuxiliar::DOCUMENTO,
            'Egresos',
            round((float) $fila->valor, 2),
            (string) $fila->id_egreso,
            $terceros[trim((string) $fila->tercero)] ?? '',
            (string) $fila->objeto,
            (string) $fila->fecha,
            'Activo',
            'tesoreria/pagos/egresos/ver/'.$fila->id_egreso,
        ), $filas);
    }

    /**
     * Los egresos de nómina activos del rango: lo devengado, sin los tipos
     * SE, PE, DS, RE y FS (aportes y descuentos).
     *
     * @return list<FilaAuxiliar>
     */
    public function egresosNomina(FiltrosAuxiliar $filtros): array
    {
        $query = $this->db->table('tesoegresosnomina_det as TD')->join('tesoegresosnomina as TE', 'TE.id_egreso', '=', 'TD.id_egreso')
            ->join('humnomina_aprobado as ap', 'ap.id_aprob', '=', 'TE.id_orden')->join('humnomina as hum', 'hum.id_nom', '=', 'ap.id_nom')
            ->whereIn('TE.vigencia', $filtros->vigencias())->whereBetween('TE.fecha', [$filtros->fechaInicial, $filtros->fechaFinal])
            ->where('TE.estado', 'S')->whereNotIn('TD.tipo', ['SE', 'PE', 'DS', 'RE', 'FS']);
        self::filtrar($query, $filtros->rubro, ['cuenta' => 'TD.cuentap', 'seccion' => 'TD.seccion_presupuestal', 'medio' => 'TD.medio_pago', 'vigencia_gasto' => 'TD.vigencia_gasto', 'fuente' => 'TD.fuente', 'bpin' => 'TD.bpin', 'indicador' => 'TD.indicador_producto', 'meta' => 'TD.meta']);
        $filas = $query->groupBy('TE.id_egreso')->orderBy('TE.fecha')->orderBy('TE.id_egreso')
            ->selectRaw('TE.id_egreso, MIN(TE.fecha) AS fecha, MIN(TE.tercero) AS tercero, MIN(TE.concepto) AS objeto, MIN(hum.tipo) AS tipo, SUM(TD.valordevengado) AS valor')->get()->all();
        $terceros = $this->terceros->nombres(array_map(fn (object $fila): string => (string) $fila->tercero, $filas));

        return array_map(fn (object $fila): FilaAuxiliar => new FilaAuxiliar(
            FilaAuxiliar::DOCUMENTO,
            'Egresos nomina',
            round((float) $fila->valor, 2),
            (string) $fila->id_egreso,
            $terceros[trim((string) $fila->tercero)] ?? '',
            (string) $fila->objeto,
            (string) $fila->fecha,
            'Activo',
            (string) $fila->tipo === '1' ? 'tesoreria/pagos/nomina/empleados/ver/1/'.$fila->id_egreso : 'tesoreria/pagos/nomina/planilla/ver/2/'.$fila->id_egreso,
        ), $filas);
    }

    /**
     * Las disponibilidades o compromisos del rango por documento: sus líneas
     * 201 menos sus reversiones 4xx, con los datos de la cabecera 201.
     *
     * @param  list<string>  $columnas  las columnas de la cabecera (`H`) que se leen
     * @return list<object>
     */
    private function documentosPresupuestales(FiltrosAuxiliar $filtros, string $cabecera, string $detalle, array $columnas): array
    {
        $movimientos = $this->db->table($detalle.' as DET')
            ->join($cabecera.' as CAB', fn ($join) => $join->on('CAB.vigencia', '=', 'DET.vigencia')->on('CAB.consvigencia', '=', 'DET.consvigencia'))
            ->whereRaw("((CAB.tipo_mov = '201' AND DET.tipo_mov = '201') OR (CAB.tipo_mov LIKE '4%' AND DET.tipo_mov LIKE '4%'))")
            ->whereBetween('CAB.fecha', [$filtros->fechaInicial, $filtros->fechaFinal])->whereIn('DET.vigencia', $filtros->vigencias());
        self::filtrar($movimientos, $filtros->rubro, ['cuenta' => 'DET.cuenta', 'seccion' => 'DET.seccion_presupuestal', 'medio' => 'DET.medio_pago', 'vigencia_gasto' => 'DET.codigo_vigenciag', 'fuente' => 'DET.fuente', 'bpin' => 'DET.bpim', 'indicador' => 'DET.indicador_producto', 'meta' => 'DET.meta']);
        $movimientos->groupBy('DET.vigencia', 'DET.consvigencia')
            ->selectRaw("DET.vigencia, DET.consvigencia, SUM(IF(DET.tipo_mov = '201', DET.valor, -DET.valor)) AS valor");

        return $this->db->query()->fromSub($movimientos, 'M')
            ->leftJoin($cabecera.' as H', fn ($join) => $join->on('H.vigencia', '=', 'M.vigencia')->on('H.consvigencia', '=', 'M.consvigencia')->where('H.tipo_mov', '=', '201'))
            ->orderByRaw('H.fecha IS NULL, H.fecha')->orderBy('M.vigencia')->orderBy('M.consvigencia')
            ->get(['M.vigencia', 'M.consvigencia', 'M.valor', 'H.fecha', 'H.estado', ...$columnas])->all();
    }

    /**
     * Los filtros del rubro con los nombres de columna de cada tabla: cuenta,
     * BPIN, indicador y meta por el comienzo (vacíos no filtran, pero dejan
     * fuera los nulos, como el `LIKE '%'` de la legacy); dependencia, vigencia
     * del gasto, medio de pago y fuente exactos.
     *
     * @param  array{cuenta: string, seccion: string, medio: string, vigencia_gasto: string, fuente: string, bpin: string, indicador: string, meta: string}  $columnas
     */
    public static function filtrar(Builder $query, RubroAuxiliar $rubro, array $columnas): void
    {
        foreach (['cuenta' => $rubro->cuenta, 'bpin' => $rubro->bpin, 'indicador' => $rubro->indicador, 'meta' => $rubro->meta] as $campo => $valor) {
            $query->where($columnas[$campo], 'like', addcslashes($valor, '%_\\').'%');
        }
        $query->where($columnas['seccion'], $rubro->dependencia)->where($columnas['medio'], $rubro->medioPago)
            ->where($columnas['vigencia_gasto'], $rubro->vigenciaGasto)->where($columnas['fuente'], $rubro->fuente);
    }
}
