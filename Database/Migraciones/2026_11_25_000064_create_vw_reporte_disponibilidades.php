<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE OR REPLACE VIEW vw_reporte_disponibilidades AS

        SELECT
        cab.consvigencia AS cdp,
        cab.fecha AS fecha,
        det.seccion_presupuestal AS dependencia,
        det.cuenta AS tipo,
        det.codigo_vigenciag AS vigencia_gasto,
        SUM(det.valor) AS valor
        FROM ccpetcdp_detalle AS det
        INNER JOIN ccpetcdp AS cab
        ON cab.consvigencia = det.consvigencia
        AND cab.vigencia = det.vigencia
        WHERE
        cab.tipo_mov = '201'
        AND det.tipo_mov = '201'
        AND cab.estado <> 'N'
        GROUP BY
        cab.consvigencia,
        cab.fecha,
        det.seccion_presupuestal,
        det.cuenta,
        det.codigo_vigenciag
        ";

        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP VIEW IF EXISTS vw_reporte_disponibilidades",[]);
    }
};
?>