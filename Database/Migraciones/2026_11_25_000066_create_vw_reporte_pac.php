<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE OR REPLACE VIEW vw_reporte_pac AS

        SELECT
        'RECAUDO' AS tipo_movimiento,
        DATE_FORMAT(cab.fecha, '%Y-%m') AS mes,
        det.vigencia_gasto AS vigencia,
        det.fuente AS fuente,
        SUM(det.valor) AS valor
        FROM tesoreciboscaja cab
        INNER JOIN pptorecibocajappto det
        ON cab.id_recibos = det.idrecibo
        WHERE NOT(cab.estado = 'N' OR cab.estado = 'R')
        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        DATE_FORMAT(cab.fecha, '%Y-%m') AS mes,
        det.vigencia_gasto AS vigencia,
        det.fuente AS fuente,
        SUM(det.valor) AS valor
        FROM tesosinreciboscaja cab
        INNER JOIN pptosinrecibocajappto det
        ON cab.id_recibos = det.idrecibo
        WHERE NOT(cab.estado = 'N' OR cab.estado = 'R')
        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        DATE_FORMAT(cab.fecha, '%Y-%m') AS mes,
        det.vigencia_gasto AS vigencia,
        det.fuente AS fuente,
        SUM(det.valor) AS valor
        FROM tesonotasbancarias_cab cab
        INNER JOIN pptonotasbanppto det
        ON cab.id_comp = det.idrecibo
        WHERE NOT(cab.estado = 'N' OR cab.estado = 'R')
        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        DATE_FORMAT(cab.fecha, '%Y-%m')  AS mes,
        det.vigencia_gasto AS vigencia,
        det.fuente AS fuente,
        SUM(det.valor) AS valor
        FROM tesorecaudotransferencia cab
        INNER JOIN pptoingtranppto det
        ON det.idrecibo = cab.id_recaudo
        WHERE NOT(cab.estado = 'N' OR cab.estado = 'R')
        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        DATE_FORMAT(cab.fecha, '%Y-%m') AS mes,
        det.vigencia_gasto AS vigencia,
        det.fuente AS fuente,
        SUM(det.valor) as valor
        FROM tesoegresos cab
        INNER JOIN pptoretencionpago det
        ON cab.id_egreso = det.idrecibo
        WHERE cab.estado != 'N'
        AND cab.tipo_mov = '201'
        AND det.tipo = 'egreso'
        AND NOT EXISTS (
            SELECT 1
            FROM tesoegresos tra
            WHERE tra.id_egreso = cab.id_egreso
                AND tra.tipo_mov = '401'
        )
        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        DATE_FORMAT(cab.fecha, '%Y-%m') AS mes,
        det.vigencia_gasto AS vigencia,
        det.fuente As fuente,
        SUM(det.valor) AS valor
        FROM tesosuperavit cab
        INNER JOIN tesosuperavit_det det
        ON cab.id = det.id_tesosuperavit
        WHERE cab.estado = 'S'
        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        DATE_FORMAT(cab.fecha, '%Y-%m') AS mes,
        det.vigencia_gasto AS vigencia,
        det.fuente AS fuente,
        SUM(det.valor) AS valor
        FROM tesopagotercerosvigant cab
        INNER JOIN pptoretencionotrosegresos det
        ON cab.id_pago = det.idrecibo
        WHERE cab.estado != 'N'
        AND det.tipo = 'egreso'
        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        DATE_FORMAT(cab.fecha, '%Y-%m') AS mes,
        det.vigencia_gasto AS vigencia,
        det.fuente AS fuente,
        SUM(det.valor) AS valor
        FROM tesoordenpago cab
        INNER JOIN pptoretencionpago det
        ON cab.id_orden = det.idrecibo
        WHERE cab.estado != 'N'
        AND det.tipo = 'orden'
        AND cab.tipo_mov = '201'
        AND NOT EXISTS (
            SELECT 1
            FROM tesoordenpago tca
            WHERE tca.id_orden = cab.id_orden
                AND tca.tipo_mov = '401'
        )
        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        DATE_FORMAT(cab.fecha_recaudo, '%Y-%m') AS mes,
        det.vigencia_gasto AS vigencia,
        det.fuente AS fuente,
        SUM(det.valor) AS valor
        FROM srv_recaudo_factura cab
        INNER JOIN srv_recaudo_factura_ppto det
        ON cab.codigo_recaudo = det.codigo_recaudo
        WHERE cab.estado != 'REVERSADO'
        GROUP BY DATE_FORMAT(cab.fecha_recaudo, '%Y-%m'), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        DATE_FORMAT(cab.fecha_acuerdo, '%Y-%m') AS mes,
        det.vigencia_gasto AS vigencia,
        det.fuente AS fuente,
        SUM(det.valor) AS valor
        FROM srv_acuerdo_cab cab
        INNER JOIN srv_acuerdo_ppto det
        ON cab.codigo_acuerdo = det.codigo_acuerdo
        WHERE cab.estado_acuerdo != 'Reversado'
        GROUP BY DATE_FORMAT(cab.fecha_acuerdo, '%Y-%m'), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
        'RECAUDO' AS tipo_movimiento,
        DATE_FORMAT(cab.fecha, '%Y-%m') AS mes,
        det.vigencia_gasto AS vigencia,
        det.fuente AS fuente,
        SUM(det.valor) AS valor
        FROM tesoreservas cab
        INNER JOIN tesoreservas_det det
        ON cab.id = det.id_reserva
        WHERE cab.estado = 'S'
        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente


        UNION ALL

        SELECT
        'PAGO' AS tipo_movimiento,
        DATE_FORMAT(cab.fecha, '%Y-%m') AS mes,
        det.codigo_vigenciag AS vigencia,
        det.fuente AS fuente,
        SUM(det.valor) AS valor
        FROM tesoegresos cab
        INNER JOIN tesoordenpago_det det
        ON cab.id_orden = det.id_orden
        WHERE det.tipo_mov = '201'
        AND cab.tipo_mov = '201'
        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.codigo_vigenciag, det.fuente

        UNION ALL

        SELECT
        'PAGO' AS tipo_movimiento,
        DATE_FORMAT(cab.fecha, '%Y-%m') AS mes,
        det.vigencia_gasto AS vigencia,
        det.fuente AS fuente,
        SUM(det.valordevengado) AS valor
        FROM tesoegresosnomina cab
        INNER JOIN tesoegresosnomina_det det
        ON cab.id_egreso = det.id_egreso
        WHERE det.tipo_mov = '201'
        AND cab.tipo_mov = '201'
        AND NOT(det.tipo = 'SE' OR det.tipo = 'PE' OR det.tipo = 'DS'
            OR det.tipo = 'RE' OR det.tipo = 'FS')
        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
        'PAGO' AS tipo_movimiento,
        DATE_FORMAT(cab.fecha, '%Y-%m') AS mes,
        det.codigo_vigenciag AS vigencia,
        det.fuente AS fuente,
        -SUM(det.valor) AS valor
        FROM tesoegresos cab
        INNER JOIN tesoordenpago_det det
        ON cab.id_orden = det.id_orden
        WHERE det.tipo_mov = '401'
        AND cab.tipo_mov = '401'
        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.codigo_vigenciag, det.fuente

        UNION ALL

        SELECT
        'PAGO' AS tipo_movimiento,
        DATE_FORMAT(cab.fecha, '%Y-%m') AS mes,
        det.vigencia_gasto AS vigencia,
        det.fuente AS fuente,
        -SUM(det.valordevengado) AS valor
        FROM tesoegresosnomina cab
        INNER JOIN tesoegresosnomina_det det
        ON cab.id_egreso = det.id_egreso
        WHERE det.tipo_mov = '401'
        AND cab.tipo_mov = '401'
        AND NOT(det.tipo = 'SE' OR det.tipo = 'PE' OR det.tipo = 'DS'
        OR det.tipo = 'RE' OR det.tipo = 'FS')
        GROUP BY DATE_FORMAT(cab.fecha, '%Y-%m'), det.vigencia_gasto, det.fuente
        ";

        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP VIEW IF EXISTS vw_reporte_pac",[]);
    }
};
?>
