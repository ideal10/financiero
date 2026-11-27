<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE OR REPLACE VIEW vw_reporte_fuentes AS

        SELECT
            'RECAUDO' AS tipo_movimiento,
            DATE(cab.fecha) AS fecha,
            det.vigencia_gasto AS vigencia,
            det.fuente AS fuente,
            SUM(det.valor) AS valor
        FROM tesoreciboscaja cab
        INNER JOIN pptorecibocajappto det ON cab.id_recibos = det.idrecibo
        WHERE NOT(cab.estado = 'N' OR cab.estado = 'R')
        GROUP BY DATE(cab.fecha), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
            'RECAUDO',
            DATE(cab.fecha),
            det.vigencia_gasto,
            det.fuente,
            SUM(det.valor)
        FROM tesosinreciboscaja cab
        INNER JOIN pptosinrecibocajappto det ON cab.id_recibos = det.idrecibo
        WHERE NOT(cab.estado = 'N' OR cab.estado = 'R')
        GROUP BY DATE(cab.fecha), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
            'RECAUDO',
            DATE(cab.fecha),
            det.vigencia_gasto,
            det.fuente,
            SUM(det.valor)
        FROM tesonotasbancarias_cab cab
        INNER JOIN pptonotasbanppto det ON cab.id_comp = det.idrecibo
        WHERE NOT(cab.estado = 'N' OR cab.estado = 'R')
        GROUP BY DATE(cab.fecha), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
            'RECAUDO',
            DATE(cab.fecha),
            det.vigencia_gasto,
            det.fuente,
            SUM(det.valor)
        FROM tesorecaudotransferencia cab
        INNER JOIN pptoingtranppto det ON det.idrecibo = cab.id_recaudo
        WHERE NOT(cab.estado = 'N' OR cab.estado = 'R')
        GROUP BY DATE(cab.fecha), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
            'RECAUDO',
            DATE(cab.fecha),
            det.vigencia_gasto,
            det.fuente,
            SUM(det.valor)
        FROM tesoegresos cab
        INNER JOIN pptoretencionpago det ON cab.id_egreso = det.idrecibo
        WHERE cab.estado != 'N'
            AND cab.tipo_mov = '201'
            AND det.tipo = 'egreso'
            AND NOT EXISTS (
                SELECT 1
                FROM tesoegresos tra
                WHERE tra.id_egreso = cab.id_egreso
                    AND tra.tipo_mov = '401'
            )
        GROUP BY DATE(cab.fecha), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
            'RECAUDO',
            DATE(cab.fecha),
            det.vigencia_gasto,
            det.fuente,
            SUM(det.valor)
        FROM tesosuperavit cab
        INNER JOIN tesosuperavit_det det ON cab.id = det.id_tesosuperavit
        WHERE cab.estado = 'S'
        GROUP BY DATE(cab.fecha), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
            'RECAUDO',
            DATE(cab.fecha),
            det.vigencia_gasto,
            det.fuente,
            SUM(det.valor)
        FROM tesopagotercerosvigant cab
        INNER JOIN pptoretencionotrosegresos det ON cab.id_pago = det.idrecibo
        WHERE cab.estado != 'N'
            AND det.tipo = 'egreso'
        GROUP BY DATE(cab.fecha), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
            'RECAUDO',
            DATE(cab.fecha),
            det.vigencia_gasto,
            det.fuente,
            SUM(det.valor)
        FROM tesoordenpago cab
        INNER JOIN pptoretencionpago det ON cab.id_orden = det.idrecibo
        WHERE cab.estado != 'N'
            AND det.tipo = 'orden'
            AND cab.tipo_mov = '201'
            AND NOT EXISTS (
                SELECT 1
                FROM tesoordenpago tca
                WHERE tca.id_orden = cab.id_orden
                    AND tca.tipo_mov = '401'
            )
        GROUP BY DATE(cab.fecha), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
            'RECAUDO',
            DATE(cab.fecha_recaudo),
            det.vigencia_gasto,
            det.fuente,
            SUM(det.valor)
        FROM srv_recaudo_factura cab
        INNER JOIN srv_recaudo_factura_ppto det
            ON cab.codigo_recaudo = det.codigo_recaudo
        WHERE cab.estado != 'REVERSADO'
        GROUP BY DATE(cab.fecha_recaudo), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
            'RECAUDO',
            DATE(cab.fecha_acuerdo),
            det.vigencia_gasto,
            det.fuente,
            SUM(det.valor)
        FROM srv_acuerdo_cab cab
        INNER JOIN srv_acuerdo_ppto det
            ON cab.codigo_acuerdo = det.codigo_acuerdo
        WHERE cab.estado_acuerdo != 'Reversado'
        GROUP BY DATE(cab.fecha_acuerdo), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
            'RECAUDO',
            DATE(cab.fecha),
            det.vigencia_gasto,
            det.fuente,
            SUM(det.valor)
        FROM tesoreservas cab
        INNER JOIN tesoreservas_det det ON cab.id = det.id_reserva
        WHERE cab.estado = 'S'
        GROUP BY DATE(cab.fecha), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
            'PAGO',
            DATE(cab.fecha),
            det.codigo_vigenciag,
            det.fuente,
            SUM(det.valor)
        FROM tesoegresos cab
        INNER JOIN tesoordenpago_det det ON cab.id_orden = det.id_orden
        WHERE det.tipo_mov = '201'
            AND cab.tipo_mov = '201'
        GROUP BY DATE(cab.fecha), det.codigo_vigenciag, det.fuente

        UNION ALL

        SELECT
            'PAGO',
            DATE(cab.fecha),
            det.vigencia_gasto,
            det.fuente,
            SUM(det.valordevengado)
        FROM tesoegresosnomina cab
        INNER JOIN tesoegresosnomina_det det ON cab.id_egreso = det.id_egreso
        WHERE det.tipo_mov = '201'
            AND cab.tipo_mov = '201'
            AND NOT(
                det.tipo = 'SE' OR det.tipo = 'PE' OR det.tipo = 'DS'
                OR det.tipo = 'RE' OR det.tipo = 'FS'
            )
        GROUP BY DATE(cab.fecha), det.vigencia_gasto, det.fuente

        UNION ALL

        SELECT
            'PAGO',
            DATE(cab.fecha),
            det.codigo_vigenciag,
            det.fuente,
            -SUM(det.valor)
        FROM tesoegresos cab
        INNER JOIN tesoordenpago_det det ON cab.id_orden = det.id_orden
        WHERE det.tipo_mov = '401'
            AND cab.tipo_mov = '401'
        GROUP BY DATE(cab.fecha), det.codigo_vigenciag, det.fuente

        UNION ALL


        SELECT
            'PAGO',
            DATE(cab.fecha),
            det.vigencia_gasto,
            det.fuente,
            -SUM(det.valordevengado)
        FROM tesoegresosnomina cab
        INNER JOIN tesoegresosnomina_det det ON cab.id_egreso = det.id_egreso
        WHERE det.tipo_mov = '401'
            AND cab.tipo_mov = '401'
            AND NOT(
                det.tipo = 'SE' OR det.tipo = 'PE' OR det.tipo = 'DS'
                OR det.tipo = 'RE' OR det.tipo = 'FS'
            )
        GROUP BY DATE(cab.fecha), det.vigencia_gasto, det.fuente
        ";

        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP VIEW IF EXISTS vw_reporte_fuentes",[]);
    }
};
?>
