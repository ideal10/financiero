<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE VIEW vw_ejecucion_gastos AS

        SELECT
            'INICIAL' AS movimiento,
            CONCAT(det.vigencia, '-01-01') AS fecha,
            det.vigencia AS vigencia,
            det.cuenta AS cuenta,
            '' AS bpim,
            '' AS indicador,
            det.fuente AS fuente,
            det.seccion_presupuestal AS seccion_presupuestal,
            det.vigencia_gasto AS vigencia_gasto,
            det.medio_pago AS medio_pago,
            COALESCE(det.area, '') AS area,
            '' AS meta,
            det.valor AS valor
        FROM ccpetinicialgastosfun det

        UNION ALL

        SELECT
            'INICIAL',
            CONCAT(cab.vigencia, '-01-01'),
            cab.vigencia,
            '',
            cab.codigo,
            det.indicador_producto,
            det.id_fuente,
            cab.idunidadej,
            det.vigencia_gasto,
            'CSF',
            COALESCE(det.area, ''),
            det.metas,
            det.valorcsf
        FROM ccpproyectospresupuesto cab
        INNER JOIN ccpproyectospresupuesto_presupuesto det
            ON cab.id = det.codproyecto
        WHERE det.valorcsf > 0

        UNION ALL

        SELECT
            'INICIAL',
            CONCAT(cab.vigencia, '-01-01'),
            cab.vigencia,
            '',
            cab.codigo,
            det.indicador_producto,
            det.id_fuente,
            cab.idunidadej,
            det.vigencia_gasto,
            'SSF',
            COALESCE(det.area, ''),
            det.metas,
            det.valorssf
        FROM ccpproyectospresupuesto cab
        INNER JOIN ccpproyectospresupuesto_presupuesto det
            ON cab.id = det.codproyecto
        WHERE det.valorssf > 0

        UNION ALL

        SELECT
            'ADICION',
            det.fecha,
            det.vigencia,
            det.cuenta,
            COALESCE(det.bpim, ''),
            COALESCE(det.programatico, ''),
            det.fuente,
            det.seccion_presupuestal,
            det.codigo_vigenciag,
            det.medio_pago,
            COALESCE(det.area, ''),
            COALESCE(det.meta, ''),
            det.valor
        FROM ccpet_adiciones det
        WHERE det.tipo_cuenta = 'G'

        UNION ALL

        SELECT
            'REDUCCION',
            det.fecha,
            det.vigencia,
            det.cuenta,
            COALESCE(det.bpim, ''),
            COALESCE(det.programatico, ''),
            det.fuente,
            det.seccion_presupuestal,
            det.codigo_vigenciag,
            det.medio_pago,
            COALESCE(det.area, ''),
            COALESCE(det.meta, ''),
            det.valor
        FROM ccpet_reducciones det
        WHERE det.tipo_cuenta = 'G'

        UNION ALL

        SELECT
            CASE
                WHEN det.tipo = 'C' THEN 'CREDITO'
                ELSE 'CONTRACREDITO'
            END,
            det.fecha,
            det.vigencia,
            det.cuenta,
            COALESCE(det.bpim, ''),
            COALESCE(det.programatico, ''),
            det.fuente,
            det.seccion_presupuestal,
            det.codigo_vigenciag,
            det.medio_pago,
            COALESCE(det.area, ''),
            COALESCE(det.meta, ''),
            det.valor
        FROM ccpet_traslados det

        UNION ALL

        SELECT
            CASE
                WHEN det.tipo_mov = '201' THEN 'DISPONIBILIDAD'
                ELSE 'DISPONIBILIDAD_LIBERADA'
            END,
            cab.fecha,
            det.vigencia,
            det.cuenta,
            COALESCE(det.bpim, ''),
            COALESCE(det.indicador_producto, ''),
            det.fuente,
            det.seccion_presupuestal,
            det.codigo_vigenciag,
            det.medio_pago,
            COALESCE(det.area, ''),
            COALESCE(det.meta, ''),
            det.valor
        FROM ccpetcdp_detalle det
        INNER JOIN ccpetcdp cab
            ON cab.consvigencia = det.consvigencia
            AND cab.vigencia = det.vigencia
            AND cab.tipo_mov = det.tipo_mov

        UNION ALL

        SELECT
            CASE
                WHEN det.tipo_mov = '201' THEN 'COMPROMISO'
                ELSE 'COMPROMISO_LIBERADO'
            END,
            cab.fecha,
            det.vigencia,
            det.cuenta,
            COALESCE(det.bpim, ''),
            COALESCE(det.indicador_producto, ''),
            det.fuente,
            det.seccion_presupuestal,
            det.codigo_vigenciag,
            det.medio_pago,
            COALESCE(det.area, ''),
            COALESCE(det.meta, ''),
            det.valor
        FROM ccpetrp_detalle det
        INNER JOIN ccpetrp cab
            ON cab.consvigencia = det.consvigencia
            AND cab.vigencia = det.vigencia
            AND cab.tipo_mov = det.tipo_mov

        UNION ALL

        SELECT
            'OBLIGACION',
            cab.fecha,
            det.vigencia,
            det.cuentap,
            COALESCE(det.bpim, ''),
            COALESCE(det.indicador_producto, ''),
            det.fuente,
            det.seccion_presupuestal,
            det.codigo_vigenciag,
            det.medio_pago,
            COALESCE(det.area, ''),
            COALESCE(det.meta, ''),
            det.valor
        FROM tesoordenpago_det det
        INNER JOIN tesoordenpago cab
            ON cab.id_orden = det.id_orden
        WHERE cab.estado NOT IN ('R', 'N')
            AND (
                det.bpim = ''
                OR (det.meta IS NOT NULL AND det.meta <> '')
            )

        UNION ALL

        SELECT
            'OBLIGACION',
            cab.fecha,
            det.vigencia,
            det.cuenta,
            COALESCE(det.bpim, ''),
            COALESCE(det.indicador_producto, ''),
            det.fuente,
            det.seccion_presupuestal,
            det.codigo_vigenciag,
            det.medio_pago,
            COALESCE(det.area, ''),
            COALESCE(det.meta, ''),
            det.valor
        FROM ccpetrp_detalle det
        INNER JOIN ccpetrp cab
            ON cab.consvigencia = det.consvigencia
            AND cab.vigencia = det.vigencia
        INNER JOIN humnomina_aprobado hn
            ON cab.vigencia = hn.vigencia
            AND cab.consvigencia = hn.id_rp
        WHERE hn.estado != 'N'
            AND cab.tipo_mov = '201'
            AND det.tipo_mov = '201'

        UNION ALL

        SELECT
            'OBLIGACION',
            cab.fecha,
            det.vigencia,
            det.cuenta,
            COALESCE(det.bpim, ''),
            COALESCE(det.indicador_producto, ''),
            det.fuente,
            det.seccion_presupuestal,
            det.codigo_vigenciag,
            det.medio_pago,
            COALESCE(det.area, ''),
            COALESCE(det.meta, ''),
            -det.valor
        FROM ccpetrp_detalle det
        INNER JOIN ccpetrp cab
            ON cab.consvigencia = det.consvigencia
            AND cab.vigencia = det.vigencia
        INNER JOIN humnomina_aprobado hn
            ON cab.vigencia = hn.vigencia
            AND cab.consvigencia = hn.id_rp
        WHERE hn.estado != 'N'
            AND cab.tipo_mov LIKE '4%'
            AND det.tipo_mov LIKE '4%'

        UNION ALL

        SELECT
            'EGRESO',
            cab.fecha,
            det.vigencia,
            det.cuentap,
            COALESCE(det.bpim, ''),
            COALESCE(det.indicador_producto, ''),
            det.fuente,
            det.seccion_presupuestal,
            det.codigo_vigenciag,
            det.medio_pago,
            COALESCE(det.area, ''),
            COALESCE(det.meta, ''),
            det.valor
        FROM tesoordenpago_det det
        INNER JOIN tesoegresos cab
            ON det.id_orden = cab.id_orden
        WHERE cab.estado NOT IN ('N', 'R')
        AND (
            det.bpim = ''
            OR (det.meta IS NOT NULL AND TRIM(det.meta) <> '')
        )

        UNION ALL

        SELECT
            'EGRESO_NOMINA',
            cab.fecha,
            det.vigencia_gasto,
            det.cuentap,
            COALESCE(det.bpin, ''),
            COALESCE(det.indicador_producto, ''),
            det.fuente,
            det.seccion_presupuestal,
            det.vigencia_gasto,
            det.medio_pago,
            '',
            COALESCE(det.meta, ''),
            det.valordevengado
        FROM tesoegresosnomina_det det
        INNER JOIN tesoegresosnomina cab
            ON cab.id_egreso = det.id_egreso
        WHERE cab.estado = 'S'
            AND det.tipo NOT IN ('SE', 'PE', 'DS', 'RE', 'FS')
            AND (
                (
                    COALESCE(det.bpin, '') = ''
                    AND SUBSTRING(det.cuentap, 1, 3) IN ('2.1', '2.2', '2.4')
                )
                OR
                (
                    COALESCE(det.bpin, '') <> ''
                    AND SUBSTRING(det.cuentap, 1, 3) = '2.3'
                    AND det.meta IS NOT NULL
                    AND TRIM(det.meta) <> ''
                )
            )
        ";

        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP VIEW IF EXISTS vw_ejecucion_gastos",[]);
    }
};
?>