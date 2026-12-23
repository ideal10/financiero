<?php
/**
 * Los bienes y servicios de la ejecución de ingresos se leen de su recaudo
 * (`teso_ingreso_bienes_servicios`), que es quien llena `pptobienesyservicios`.
 * La vista los unía con la liquidación, que tiene otra numeración y otra
 * fecha. Lo demás es igual a la migración 000063.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $sql = "

        SELECT
        'INICIAL' AS tipo_movimiento,
        NULL AS fecha_movimiento,
        det.vigencia AS vigencia,
        det.cuenta AS cuenta,
        det.fuente AS fuente,
        det.seccion_presupuestal AS seccion_presupuestal,
        det.vigencia_gasto AS vigencia_gasto,
        det.medio_pago AS medio_pago,
        det.valor AS valor,
        'ccpetinicialing' AS origen
        FROM ccpetinicialing det

        UNION ALL

        SELECT
        'ADICION' AS tipo_movimiento,
        det.fecha AS fecha_movimiento,
        det.vigencia AS vigencia,
        det.cuenta AS cuenta,
        det.fuente AS fuente,
        det.seccion_presupuestal AS seccion_presupuestal,
        det.codigo_vigenciag AS vigencia_gasto,
        det.medio_pago AS medio_pago,
        det.valor AS valor,
        'ccpet_adiciones' AS origen
        FROM ccpet_adiciones det
        WHERE det.bpim = ''
        AND det.tipo_cuenta = 'I'

        UNION ALL

        SELECT
        'REDUCCION' AS tipo_movimiento,
        det.fecha AS fecha_movimiento,
        det.vigencia AS vigencia,
        det.cuenta AS cuenta,
        det.fuente AS fuente,
        det.seccion_presupuestal AS seccion_presupuestal,
        det.codigo_vigenciag AS vigencia_gasto,
        det.medio_pago AS medio_pago,
        det.valor AS valor,
        'ccpet_reducciones' AS origen
        FROM ccpet_reducciones det
        WHERE det.bpim = ''
        AND det.tipo_cuenta = 'I'

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        trc.fecha AS fecha_movimiento,
        det.vigencia AS vigencia,
        det.cuenta AS cuenta,
        det.fuente AS fuente,
        det.seccion_presupuestal AS seccion_presupuestal,
        det.vigencia_gasto AS vigencia_gasto,
        det.medio_pago AS medio_pago,
        det.valor AS valor,
        'pptorecibocajappto' AS origen
        FROM pptorecibocajappto det
        INNER JOIN tesoreciboscaja trc
        ON trc.id_recibos = det.idrecibo
        WHERE NOT (trc.estado = 'N' OR trc.estado = 'R')
        AND NOT (det.tipo = 'R')

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        trc.fecha AS fecha_movimiento,
        det.vigencia AS vigencia,
        det.cuenta AS cuenta,
        det.fuente AS fuente,
        det.seccion_presupuestal AS seccion_presupuestal,
        det.vigencia_gasto AS vigencia_gasto,
        det.medio_pago AS medio_pago,
        det.valor AS valor,
        'tesoindustriaretencione_ppto' AS origen
        FROM tesoindustriaretencione_ppto det
        INNER JOIN tesoindustriaretenciones_cab trc
        ON trc.id = det.idrecibo
        WHERE NOT (trc.estado = 'N' OR trc.estado = 'R')
        AND NOT (det.tipo = 'R')

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        tsrc.fecha AS fecha_movimiento,
        det.vigencia AS vigencia,
        det.cuenta AS cuenta,
        det.fuente AS fuente,
        det.seccion_presupuestal AS seccion_presupuestal,
        det.vigencia_gasto AS vigencia_gasto,
        det.medio_pago AS medio_pago,
        det.valor AS valor,
        'pptosinrecibocajappto' AS origen
        FROM pptosinrecibocajappto det
        INNER JOIN tesosinreciboscaja tsrc
        ON tsrc.id_recibos=det.idrecibo
        WHERE NOT (tsrc.estado='N' OR tsrc.estado='R')

        UNION ALL


        SELECT
        'RECAUDO' AS tipo_movimiento,
        tsrc.fecha AS fecha_movimiento,
        det.vigencia AS vigencia,
        det.cuenta AS cuenta,
        det.fuente AS fuente,
        det.seccion_presupuestal AS seccion_presupuestal,
        det.vigencia_gasto AS vigencia_gasto,
        det.medio_pago AS medio_pago,
        det.valor AS valor,
        'pptobienesyservicios' AS origen
        FROM pptobienesyservicios det
        INNER JOIN teso_ingreso_bienes_servicios tsrc
        ON tsrc.id_recibos = det.idrecibo
        WHERE NOT (tsrc.estado = 'N' OR tsrc.estado = 'R')

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        tsrc.fecha AS fecha_movimiento,
        det.vigencia AS vigencia,
        det.cuenta AS cuenta,
        det.fuente AS fuente,
        det.seccion_presupuestal AS seccion_presupuestal,
        det.vigencia_gasto AS vigencia_gasto,
        det.medio_pago AS medio_pago,
        det.valor AS valor,
        'ppto_trans_sin_recibocajappto' AS origen
        FROM ppto_trans_sin_recibocajappto det
        INNER JOIN trans_sin_recibos_cab tsrc
        ON tsrc.id_recibos = det.idrecibo
        WHERE NOT (tsrc.estado = 'N' OR tsrc.estado = 'R')

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        tsrc.fecha AS fecha_movimiento,
        det.vigencia AS vigencia,
        det.cuenta AS cuenta,
        det.fuente AS fuente,
        det.seccion_presupuestal AS seccion_presupuestal,
        det.vigencia_gasto AS vigencia_gasto,
        det.medio_pago AS medio_pago,
        det.valor AS valor,
        'ppto_trans_impuesto_vehicular' AS origen
        FROM ppto_trans_impuesto_vehicular det
        INNER JOIN trans_recaudo_impuesto tsrc
        ON tsrc.id = det.idrecibo
        WHERE NOT (tsrc.estado = 'N' OR tsrc.estado = 'R')

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        tnp.fecha AS fecha_movimiento,
        det.vigencia AS vigencia,
        det.cuenta AS cuenta,
        det.fuente AS fuente,
        det.seccion_presupuestal AS seccion_presupuestal,
        det.vigencia_gasto AS vigencia_gasto,
        det.medio_pago AS medio_pago,
        det.valor AS valor,
        'pptonotasbanppto' AS origen
        FROM pptonotasbanppto det
        INNER JOIN tesonotasbancarias_cab tnp
        ON tnp.id_comp = det.idrecibo
        WHERE NOT (tnp.estado = 'R' OR tnp.estado = 'N')

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        titp.fecha AS fecha_movimiento,
        det.vigencia AS vigencia,
        det.cuenta AS cuenta,
        det.fuente AS fuente,
        det.seccion_presupuestal AS seccion_presupuestal,
        det.vigencia_gasto AS vigencia_gasto,
        det.medio_pago AS medio_pago,
        det.valor AS valor,
        'pptoingtranppto' AS origen
        FROM pptoingtranppto det
        INNER JOIN tesorecaudotransferencia titp
        ON det.idrecibo = titp.id_recaudo
        WHERE NOT (titp.estado = 'N' OR titp.estado = 'R')

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        trc.fecha AS fecha_movimiento,
        det.vigencia AS vigencia,
        det.cuenta AS cuenta,
        det.fuente AS fuente,
        det.seccion_presupuestal AS seccion_presupuestal,
        det.vigencia_gasto AS vigencia_gasto,
        det.medio_pago AS medio_pago,
        det.valor AS valor,
        'pptoretencionpago_egreso' AS origen
        FROM pptoretencionpago det
        INNER JOIN tesoegresos trc
        ON trc.id_egreso = det.idrecibo
        WHERE NOT (trc.estado = 'N')
        AND trc.tipo_mov = '201'
        AND det.tipo = 'egreso'
        AND NOT EXISTS (
        SELECT 1
        FROM tesoegresos tra
        WHERE tra.id_egreso = trc.id_egreso
            AND tra.tipo_mov = '401'
        )

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        trc.fecha AS fecha_movimiento,
        det.vigencia AS vigencia,
        det.cuenta AS cuenta,
        det.fuente AS fuente,
        det.seccion_presupuestal AS seccion_presupuestal,
        det.vigencia_gasto AS vigencia_gasto,
        det.medio_pago AS medio_pago,
        det.valor AS valor,
        'pptoretencionotrosegresos' AS origen
        FROM pptoretencionotrosegresos det
        INNER JOIN tesopagotercerosvigant trc
        ON trc.id_pago = det.idrecibo
        WHERE NOT (trc.estado = 'N')
        AND trc.estado = 'S'
        AND det.tipo = 'egreso'

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        trc.fecha AS fecha_movimiento,
        det.vigencia AS vigencia,
        det.cuenta AS cuenta,
        det.fuente AS fuente,
        det.seccion_presupuestal AS seccion_presupuestal,
        det.vigencia_gasto AS vigencia_gasto,
        det.medio_pago AS medio_pago,
        det.valor AS valor,
        'pptoretencionpago_terceros' AS origen
        FROM pptoretencionpago det
        INNER JOIN tesopagotercerosvigant trc
        ON trc.id_pago = det.idrecibo
        WHERE NOT (trc.estado = 'N')
        AND trc.estado = 'S'
        AND det.tipo = 'egreso'

        UNION ALL



        SELECT
        'RECAUDO' AS tipo_movimiento,
        trc.fecha AS fecha_movimiento,
        det.vigencia AS vigencia,
        det.cuenta AS cuenta,
        det.fuente AS fuente,
        det.seccion_presupuestal AS seccion_presupuestal,
        det.vigencia_gasto AS vigencia_gasto,
        det.medio_pago AS medio_pago,
        det.valor AS valor,
        'pptoretencionpago_orden' AS origen
        FROM pptoretencionpago det
        INNER JOIN tesoordenpago trc
        ON trc.id_orden = det.idrecibo
        WHERE NOT (trc.estado = 'N')
        AND trc.tipo_mov = '201'
        AND det.tipo = 'orden'
        AND NOT EXISTS (
        SELECT 1
        FROM tesoordenpago tca
        WHERE tca.id_orden = trc.id_orden
            AND tca.tipo_mov = '401'
        )

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        trc.fecha_recaudo AS fecha_movimiento,
        det.vigencia AS vigencia,
        det.cuenta AS cuenta,
        det.fuente AS fuente,
        det.seccion_presupuestal AS seccion_presupuestal,
        det.vigencia_gasto AS vigencia_gasto,
        det.medio_pago AS medio_pago,
        det.valor AS valor,
        'srv_recaudo_factura_ppto' AS origen
        FROM srv_recaudo_factura_ppto det
        INNER JOIN srv_recaudo_factura trc
        ON trc.codigo_recaudo = det.codigo_recaudo
        WHERE NOT (trc.estado = 'REVERSADO')

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        trc.fecha_acuerdo AS fecha_movimiento,
        det.vigencia AS vigencia,
        det.cuenta AS cuenta,
        det.fuente AS fuente,
        det.seccion_presupuestal AS seccion_presupuestal,
        det.vigencia_gasto AS vigencia_gasto,
        det.medio_pago AS medio_pago,
        det.valor AS valor,
        'srv_acuerdo_ppto' AS origen
        FROM srv_acuerdo_ppto det
        INNER JOIN srv_acuerdo_cab trc
        ON trc.codigo_acuerdo = det.codigo_acuerdo
        WHERE NOT (trc.estado_acuerdo = 'Reversado')

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        tsa.fecha AS fecha_movimiento,
        NULL AS vigencia,
        det.rubro AS cuenta,
        det.fuente AS fuente,
        det.seccion_presupuestal AS seccion_presupuestal,
        det.vigencia_gasto AS vigencia_gasto,
        det.medio_pago AS medio_pago,
        det.valor AS valor,
        'tesosuperavit' AS origen
        FROM tesosuperavit tsa
        INNER JOIN tesosuperavit_det det
        ON tsa.id = det.id_tesosuperavit
        WHERE tsa.estado = 'S'

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        tsa.fecha AS fecha_movimiento,
        NULL AS vigencia,
        det.codigo AS cuenta,
        det.fuente AS fuente,
        det.dependencia AS seccion_presupuestal,
        det.vigencia_codigo AS vigencia_gasto,
        det.medio_pago AS medio_pago,
        det.valor * -1 AS valor,
        'ccpet_reversion_rubros' AS origen
        FROM ccpet_reversion_rubros tsa
        INNER JOIN ccpet_reversion_rubros_det det
        ON tsa.id_rubro = det.id_rubro
        WHERE tsa.estado = 'S'
        ";

        $this->schema->createOrReplaceView('vw_ejecucion_ingresos', $sql);
    }

    // No se devuelve: la vista de antes tomaba el documento equivocado.
    public function down(){}
};
