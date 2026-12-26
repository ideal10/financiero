<?php

declare(strict_types=1);

namespace Modules\Presupuesto\AuxiliarPresupuestal;

use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;

/**
 * El auxiliar de un rubro de ingresos en la base propia. Reemplaza
 * AuxiliarIngresosModel con sus mismas lecturas y en su mismo orden:
 * inicial, adiciones, reducciones, Definitivo, los recaudos del rango
 * (RECAUDOS), Total recaudos y Saldo por recaudar.
 *
 * Se conserva de la legacy, cada una con su prueba: la cuenta, la fuente, la
 * dependencia, la vigencia del gasto y el medio de pago se comparan exactos;
 * los recaudos que se leen por vigencia de la línea son los de los años de
 * las dos fechas; el tercero del recibo de caja sale de la liquidación de
 * predial, de industria y comercio o del recaudo, según su tipo; las
 * retenciones de egresos y de órdenes de pago son las 201 sin reversión 401.
 * Una tabla que la base no tiene no suma; si falta la tabla de la que sale
 * el tercero, el recaudo se lee sin tercero.
 *
 * Diferencias deliberadas (docs/es/presupuesto/auxiliar-presupuestal.md):
 * - una fila por documento (la legacy, una por línea);
 * - las reservas suman sus líneas del rubro (la legacy mostraba el valor de
 *   toda la reserva, y una sola por fuente y vigencia del gasto);
 * - no se repiten las retenciones de egresos como "Otros Egresos" (la legacy
 *   las volvía a leer uniéndolas a los pagos de vigencias anteriores por el
 *   número, que es de otra tabla);
 * - se leen los ingresos sin recibo de servicios públicos (la consulta
 *   legacy tenía un error de SQL y nunca devolvía nada) y los recaudos de
 *   tránsito, como en la ejecución de ingresos;
 * - una sola fila "Total recaudos" (la legacy repetía el mismo valor como
 *   "Total consulta").
 */
final readonly class AuxiliarIngresosQuery
{
    /**
     * Los recaudos, en el orden de la legacy: el comprobante, la línea (`D`),
     * su cabecera (`C`) y cómo se unen, otras uniones, las condiciones, la
     * fecha, si se filtra por la vigencia de la línea, el consecutivo, el
     * tercero (un documento que se busca en `terceros`, o el texto tal cual),
     * el objeto, el estado, el enlace (`{id}` es el consecutivo) y las
     * columnas que cambian de nombre.
     *
     * @var list<array{comprobante: string, linea: string, cabecera: string, union: string, uniones?: list<string>, condiciones: list<string>, fecha: string, vigencia: bool, id: string, tercero?: string, tercero_texto?: string, objeto?: string, estado?: string, enlace?: string, cuenta?: string, seccion?: string, medio?: string, vigencia_gasto?: string}>
     */
    public const array RECAUDOS = [
        [
            'comprobante' => 'Reservas', 'linea' => 'tesoreservas_det', 'cabecera' => 'tesoreservas', 'union' => 'C.id = D.id_reserva',
            'condiciones' => ["C.estado = 'S'"], 'fecha' => 'C.fecha', 'vigencia' => false, 'id' => 'C.id', 'estado' => 'Activo',
            'enlace' => 'tesoreria/recaudos/reservas/ver/{id}',
            'cuenta' => 'D.rubro', 'seccion' => 'D.clasificacion', 'medio' => 'D.clasificador',
        ],
        [
            'comprobante' => 'Recibo de caja', 'linea' => 'pptorecibocajappto', 'cabecera' => 'tesoreciboscaja', 'union' => 'C.id_recibos = D.idrecibo',
            'uniones' => [
                "tesoliquidapredial AS LP ON C.tipo = '1' AND LP.idpredial = C.id_recaudo",
                "tesoindustria AS TI ON C.tipo = '2' AND TI.id_industria = C.id_recaudo",
                "tesorecaudos AS TR ON C.tipo NOT IN ('1', '2') AND TR.id_recaudo = C.id_recaudo",
            ],
            'condiciones' => ["NOT(C.estado = 'N' OR C.estado = 'R')", "NOT(D.tipo = 'R')"], 'fecha' => 'C.fecha', 'vigencia' => true, 'id' => 'D.idrecibo',
            'tercero' => "COALESCE(LP.tercero, TI.tercero, TR.tercero, '')", 'objeto' => 'C.descripcion',
            'enlace' => 'tesoreria/recaudos/recibos-caja/ver/{id}',
        ],
        [
            'comprobante' => 'Superavit', 'linea' => 'tesosuperavit_det', 'cabecera' => 'tesosuperavit', 'union' => 'C.id = D.id_tesosuperavit',
            'condiciones' => ["C.estado = 'S'"], 'fecha' => 'C.fecha', 'vigencia' => false, 'id' => 'C.id', 'objeto' => 'C.concepto',
            'enlace' => 'tesoreria/recaudos/superavit/ver/{id}', 'cuenta' => 'D.rubro',
        ],
        [
            'comprobante' => 'Ingresos internos', 'linea' => 'pptosinrecibocajappto', 'cabecera' => 'tesosinreciboscaja', 'union' => 'C.id_recibos = D.idrecibo',
            'uniones' => ['tesosinrecaudos AS SR ON SR.id_recaudo = C.id_recaudo'],
            'condiciones' => ["NOT(C.estado = 'N' OR C.estado = 'R')"], 'fecha' => 'C.fecha', 'vigencia' => true, 'id' => 'D.idrecibo',
            'tercero' => "COALESCE(SR.tercero, '')", 'objeto' => "IF(C.concepto = '', SR.concepto, C.concepto)", 'enlace' => 'tesoreria/recaudos/ingresos-internos/ver/{id}',
        ],
        [
            'comprobante' => 'Bienes y Servicios', 'linea' => 'pptobienesyservicios', 'cabecera' => 'teso_ingreso_bienes_servicios', 'union' => 'C.id_recibos = D.idrecibo',
            'condiciones' => ["NOT(C.estado = 'N' OR C.estado = 'R')"], 'fecha' => 'C.fecha', 'vigencia' => true, 'id' => 'D.idrecibo',
            'tercero' => 'C.tercero', 'objeto' => 'C.concepto', 'enlace' => 'tesoreria/recaudos/bienes-servicios/ver/{id}',
        ],
        [
            'comprobante' => 'Notas bancarias', 'linea' => 'pptonotasbanppto', 'cabecera' => 'tesonotasbancarias_cab', 'union' => 'C.id_comp = D.idrecibo',
            'condiciones' => ["NOT(C.estado = 'R' OR C.estado = 'N')", 'C.vigencia IN (:vigencias)'], 'fecha' => 'C.fecha', 'vigencia' => true, 'id' => 'D.idrecibo',
            'objeto' => 'C.concepto', 'enlace' => 'tesoreria/pagos/notas-bancarias/ver/{id}',
        ],
        [
            'comprobante' => 'Recaudos Transferencias', 'linea' => 'pptoingtranppto', 'cabecera' => 'tesorecaudotransferencia', 'union' => 'C.id_recaudo = D.idrecibo',
            'condiciones' => ["NOT(C.estado = 'N' OR C.estado = 'R')"], 'fecha' => 'C.fecha', 'vigencia' => true, 'id' => 'D.idrecibo',
            'tercero' => 'C.tercero', 'objeto' => 'C.concepto', 'enlace' => 'tesoreria/recaudos/transferencia/ver/{id}',
        ],
        [
            'comprobante' => 'Recaudos servicios publicos Cumaribo', 'linea' => 'pptosinrecibocajaspppto', 'cabecera' => 'tesosinreciboscajasp', 'union' => 'C.id_recibos = D.idrecibo',
            'uniones' => ['tesobancosctas AS B ON B.cuenta = C.cuentabanco'],
            'condiciones' => ["C.estado = 'S'", 'C.vigencia = D.vigencia'], 'fecha' => 'C.fecha', 'vigencia' => true, 'id' => 'D.idrecibo',
            'tercero' => "COALESCE(B.tercero, '')",
        ],
        [
            'comprobante' => 'Egresos', 'linea' => 'pptoretencionpago', 'cabecera' => 'tesoegresos', 'union' => 'C.id_egreso = D.idrecibo',
            'condiciones' => ["NOT(C.estado = 'N')", "C.tipo_mov = '201'", "D.tipo = 'egreso'", "NOT EXISTS (SELECT 1 FROM tesoegresos AS R WHERE R.id_egreso = C.id_egreso AND R.tipo_mov = '401')"],
            'fecha' => 'C.fecha', 'vigencia' => true, 'id' => 'D.idrecibo', 'tercero' => 'C.tercero', 'objeto' => 'C.concepto',
            'enlace' => 'tesoreria/pagos/egresos/ver/{id}',
        ],
        [
            'comprobante' => 'Otros Egresos', 'linea' => 'pptoretencionotrosegresos', 'cabecera' => 'tesopagotercerosvigant', 'union' => 'C.id_pago = D.idrecibo',
            'condiciones' => ["NOT(C.estado = 'N')", "D.tipo = 'egreso'"], 'fecha' => 'C.fecha', 'vigencia' => true, 'id' => 'D.idrecibo',
            'tercero' => 'C.tercero', 'objeto' => 'C.concepto', 'enlace' => 'tesoreria/pagos/egreso-no-presupuestal/ver/{id}',
        ],
        [
            'comprobante' => 'Otros Egresos', 'linea' => 'tesopagotercerosvigant_retencionpago', 'cabecera' => 'tesopagotercerosvigant', 'union' => 'C.id_pago = D.idrecibo',
            'condiciones' => ["NOT(C.estado = 'N')", "D.tipo = 'egreso'"], 'fecha' => 'C.fecha', 'vigencia' => true, 'id' => 'D.idrecibo',
            'tercero' => 'C.tercero', 'objeto' => 'C.concepto', 'enlace' => 'tesoreria/pagos/egreso-no-presupuestal/ver/{id}',
        ],
        [
            'comprobante' => 'Orden Pago', 'linea' => 'pptoretencionpago', 'cabecera' => 'tesoordenpago', 'union' => 'C.id_orden = D.idrecibo',
            'condiciones' => ["NOT(C.estado = 'N')", "C.tipo_mov = '201'", "D.tipo = 'orden'", "NOT EXISTS (SELECT 1 FROM tesoordenpago AS R WHERE R.id_orden = C.id_orden AND R.tipo_mov = '401')"],
            'fecha' => 'C.fecha', 'vigencia' => true, 'id' => 'D.idrecibo', 'tercero' => 'C.tercero', 'objeto' => 'C.conceptorden',
            'enlace' => 'tesoreria/pagos/obligaciones/ver/{id}',
        ],
        [
            'comprobante' => 'Recaudo servicios públicos', 'linea' => 'srv_recaudo_factura_ppto', 'cabecera' => 'srv_recaudo_factura', 'union' => 'C.codigo_recaudo = D.codigo_recaudo',
            'condiciones' => ["NOT(C.estado = 'REVERSADO')"], 'fecha' => 'C.fecha_recaudo', 'vigencia' => true, 'id' => 'D.codigo_recaudo',
            'tercero' => 'C.documento', 'objeto' => 'C.concepto', 'enlace' => 'serv-visualizar-recaudo.php?codRec={id}',
        ],
        [
            'comprobante' => 'Recaudo servicios públicos', 'linea' => 'servreciboscaja_det', 'cabecera' => 'servreciboscaja', 'union' => 'C.id_recibos = D.id_recibos',
            'condiciones' => ["C.estado = 'S'"], 'fecha' => 'C.fecha', 'vigencia' => false, 'id' => 'D.id_recibos',
            'enlace' => 'serv-visualizar-recaudo.php?codRec={id}', 'cuenta' => 'D.cuentapres',
        ],
        [
            'comprobante' => 'Recaudo acuerdo servicios públicos', 'linea' => 'srv_acuerdo_ppto', 'cabecera' => 'srv_acuerdo_cab', 'union' => 'C.codigo_acuerdo = D.codigo_acuerdo',
            'condiciones' => ["NOT(C.estado_acuerdo = 'Reversado')"], 'fecha' => 'C.fecha_acuerdo', 'vigencia' => true, 'id' => 'D.codigo_acuerdo',
            'tercero_texto' => "CONCAT(C.documento, '-', C.nombre_suscriptor)", 'enlace' => 'serv-visualizarAcuerdoPago?id={id}',
        ],
        [
            'comprobante' => 'Retenciones industria y comercio', 'linea' => 'tesoindustriaretencione_ppto', 'cabecera' => 'tesoindustriaretenciones_cab', 'union' => 'C.id = D.idrecibo',
            'condiciones' => ["NOT(C.estado = 'N' OR C.estado = 'R')"], 'fecha' => 'C.fecha', 'vigencia' => true, 'id' => 'D.idrecibo',
            'tercero' => 'C.tercero', 'objeto' => 'C.concepto', 'enlace' => 'tesoreria/ica/ver/{id}',
        ],
        [
            'comprobante' => 'Tránsito sin recibo', 'linea' => 'ppto_trans_sin_recibocajappto', 'cabecera' => 'trans_sin_recibos_cab', 'union' => 'C.id_recibos = D.idrecibo',
            'condiciones' => ["NOT(C.estado = 'N' OR C.estado = 'R')"], 'fecha' => 'C.fecha', 'vigencia' => true, 'id' => 'D.idrecibo',
        ],
        [
            'comprobante' => 'Impuesto vehicular', 'linea' => 'ppto_trans_impuesto_vehicular', 'cabecera' => 'trans_recaudo_impuesto', 'union' => 'C.id = D.idrecibo',
            'condiciones' => ["NOT(C.estado = 'N' OR C.estado = 'R')"], 'fecha' => 'C.fecha', 'vigencia' => true, 'id' => 'D.idrecibo',
        ],
    ];

    public function __construct(private Connection $db, private TercerosAuxiliar $terceros)
    {
    }

    /**
     * @param  array<string, string>  $descripcion  el código y los nombres del rubro
     */
    public function auxiliar(FiltrosAuxiliar $filtros, array $descripcion = []): AuxiliarPresupuestal
    {
        $rubro = $filtros->rubro;
        $inicial = $this->db->table('ccpetinicialing')->where('cuenta', $rubro->cuenta)
            ->where('seccion_presupuestal', $rubro->dependencia)->where('vigencia_gasto', $rubro->vigenciaGasto)
            ->where('medio_pago', $rubro->medioPago)->where('fuente', $rubro->fuente)->whereIn('vigencia', $filtros->vigencias())
            ->selectRaw('COALESCE(SUM(valor), 0) AS valor, GROUP_CONCAT(DISTINCT vigencia ORDER BY vigencia) AS vigencia')->first();
        $inicial = new FilaAuxiliar(FilaAuxiliar::DOCUMENTO, 'Presupuesto inicial', round((float) ($inicial->valor ?? 0), 2), fecha: (string) ($inicial->vigencia ?? ''));
        $modificaciones = new ModificacionesAuxiliar($this->db);
        $adiciones = $modificaciones->adiciones($filtros, 'I');
        $reducciones = $modificaciones->reducciones($filtros, 'I');
        $recaudos = $this->recaudos($filtros);

        $suma = static fn (array $filas): float => round(array_sum(array_map(fn (FilaAuxiliar $fila): float => $fila->valor, $filas)), 2);
        $definitivo = round($inicial->valor + $suma($adiciones) - $suma($reducciones), 2);
        $recaudado = $suma($recaudos);
        $saldo = round($definitivo - $recaudado, 2);

        return new AuxiliarPresupuestal($filtros, [
            $inicial,
            ...$adiciones, FilaAuxiliar::total('Total adición', $suma($adiciones)),
            ...$reducciones, FilaAuxiliar::total('Total reducción', $suma($reducciones)),
            FilaAuxiliar::total('Definitivo', $definitivo),
            ...$recaudos,
            FilaAuxiliar::total('Total recaudos', $recaudado),
            FilaAuxiliar::total('Saldo por recaudar', $saldo),
        ], [
            ['etiqueta' => 'Definitivo', 'valor' => $definitivo],
            ['etiqueta' => 'Recaudos', 'valor' => $recaudado],
            ['etiqueta' => 'Saldo por recaudar', 'valor' => $saldo],
        ], $descripcion);
    }

    /**
     * Los recaudos del rango, una fila por documento, en el orden de
     * RECAUDOS.
     *
     * @return list<FilaAuxiliar>
     */
    public function recaudos(FiltrosAuxiliar $filtros): array
    {
        $tablas = [];
        foreach ($this->db->select('SHOW TABLES') as $fila) {
            $tablas[(string) array_values((array) $fila)[0]] = true;
        }

        $leidos = [];
        foreach (self::RECAUDOS as $recaudo) {
            if (! isset($tablas[$recaudo['linea']], $tablas[$recaudo['cabecera']])) {
                continue;
            }
            $sinUniones = array_filter($recaudo['uniones'] ?? [], fn (string $union): bool => ! isset($tablas[explode(' ', $union, 2)[0]]));
            if ($sinUniones !== []) {
                $recaudo = ['uniones' => [], 'tercero' => "''", 'objeto' => str_contains($recaudo['objeto'] ?? '', 'C.') ? $recaudo['objeto'] : "''"] + $recaudo;
            }
            try {
                $leidos[] = [$recaudo, $this->documentos($filtros, $recaudo)->all()];
            } catch (QueryException $error) {
                error_log(AuxiliarPresupuestal::TITULO_INGRESOS.": no se pudo leer {$recaudo['linea']}: ".$error->getMessage());
            }
        }

        $documentos = [];
        foreach ($leidos as [$recaudo, $filas]) {
            foreach ($filas as $fila) {
                if (! isset($recaudo['tercero_texto'])) {
                    $documentos[] = (string) $fila->tercero;
                }
            }
        }
        $terceros = $this->terceros->nombres($documentos);

        $resultado = [];
        foreach ($leidos as [$recaudo, $filas]) {
            foreach ($filas as $fila) {
                $tercero = trim((string) $fila->tercero);
                $resultado[] = new FilaAuxiliar(
                    FilaAuxiliar::DOCUMENTO,
                    $recaudo['comprobante'],
                    round((float) $fila->valor, 2),
                    (string) $fila->id,
                    isset($recaudo['tercero_texto']) ? $tercero : ($terceros[$tercero] ?? ''),
                    (string) $fila->objeto,
                    (string) $fila->fecha,
                    $recaudo['estado'] ?? '',
                    isset($recaudo['enlace']) ? str_replace('{id}', rawurlencode((string) $fila->id), $recaudo['enlace']) : '',
                );
            }
        }

        return $resultado;
    }

    /**
     * Los documentos de un recaudo con lo del rubro en cada uno.
     *
     * @param  array<string, mixed>  $recaudo  una fila de RECAUDOS
     * @return \Illuminate\Support\Collection<int, object>
     */
    private function documentos(FiltrosAuxiliar $filtros, array $recaudo): \Illuminate\Support\Collection
    {
        $rubro = $filtros->rubro;
        $vigencias = $filtros->vigencias();
        $query = $this->db->table($recaudo['linea'].' as D')
            ->join($recaudo['cabecera'].' as C', fn ($join) => $join->whereRaw($recaudo['union']))
            ->whereBetween($recaudo['fecha'], [$filtros->fechaInicial, $filtros->fechaFinal]);
        foreach ($recaudo['uniones'] ?? [] as $union) {
            [$tabla, $condicion] = explode(' ON ', $union, 2);
            $query->leftJoin($this->db->raw($tabla), fn ($join) => $join->whereRaw($condicion));
        }
        foreach ($recaudo['condiciones'] as $condicion) {
            if (str_contains($condicion, ':vigencias')) {
                $query->whereRaw(str_replace(':vigencias', implode(', ', array_fill(0, count($vigencias), '?')), $condicion), $vigencias);
            } else {
                $query->whereRaw($condicion);
            }
        }
        if ($recaudo['vigencia']) {
            $query->whereIn('D.vigencia', $vigencias);
        }
        $query->where($recaudo['cuenta'] ?? 'D.cuenta', $rubro->cuenta)
            ->where($recaudo['seccion'] ?? 'D.seccion_presupuestal', $rubro->dependencia)
            ->where($recaudo['medio'] ?? 'D.medio_pago', $rubro->medioPago)
            ->where($recaudo['vigencia_gasto'] ?? 'D.vigencia_gasto', $rubro->vigenciaGasto)
            ->where('D.fuente', $rubro->fuente);
        $tercero = $recaudo['tercero_texto'] ?? $recaudo['tercero'] ?? "''";
        $objeto = $recaudo['objeto'] ?? "''";

        return $query->groupBy($this->db->raw($recaudo['id']))
            ->orderByRaw("MIN({$recaudo['fecha']}), {$recaudo['id']}")
            ->selectRaw("{$recaudo['id']} AS id, MIN({$recaudo['fecha']}) AS fecha, MIN({$tercero}) AS tercero, MIN({$objeto}) AS objeto, SUM(D.valor) AS valor")
            ->get();
    }
}
