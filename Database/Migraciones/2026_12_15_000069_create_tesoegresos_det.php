<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up()
    {
        $sql = "CREATE TABLE IF NOT EXISTS tesoegresos_det (
            id_det INT UNSIGNED NOT NULL AUTO_INCREMENT,
            id_egreso INT UNSIGNED NOT NULL,
            id_orden INT UNSIGNED NOT NULL,
            id_orden_det INT UNSIGNED DEFAULT NULL,
            cuentap VARCHAR(40) NOT NULL DEFAULT '',
            cc VARCHAR(4) NOT NULL DEFAULT '',
            vigencia VARCHAR(4) NOT NULL DEFAULT '',
            fuente VARCHAR(100) NOT NULL DEFAULT '',
            productoservicio VARCHAR(50) NOT NULL DEFAULT '',
            indicador_producto VARCHAR(50) NOT NULL DEFAULT '',
            medio_pago VARCHAR(15) NOT NULL DEFAULT 'CSF',
            codigo_vigenciag VARCHAR(50) NOT NULL DEFAULT '',
            codigo_politicap VARCHAR(50) NOT NULL DEFAULT '',
            bpim VARCHAR(50) NOT NULL DEFAULT '',
            seccion_presupuestal VARCHAR(10) NOT NULL DEFAULT '',
            tipo_gasto VARCHAR(15) NOT NULL DEFAULT '',
            divipola VARCHAR(30) NOT NULL DEFAULT '',
            chip VARCHAR(30) NOT NULL DEFAULT '',
            area VARCHAR(10) DEFAULT NULL,
            detalle_sectorial VARCHAR(30) NOT NULL DEFAULT '',
            meta VARCHAR(200) NOT NULL DEFAULT '',
            cuenta_deb VARCHAR(30) NOT NULL DEFAULT '',
            valor_bruto DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            valor_retencion DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            valor_neto DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            estado CHAR(1) NOT NULL DEFAULT 'S',
            tipo_mov VARCHAR(3) NOT NULL DEFAULT '201',
            PRIMARY KEY (id_det),
            KEY idx_egreso_estado (id_egreso, estado, tipo_mov),
            KEY idx_orden_estado (id_orden, estado, tipo_mov),
            KEY idx_orden_det_estado (id_orden_det, estado, tipo_mov),
            KEY idx_cuentap_vigencia (cuentap, vigencia, estado)
        ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci";

        $this->con->update($sql, []);
    }

    public function down()
    {
        $this->con->update("DROP TABLE IF EXISTS tesoegresos_det", []);
    }
};
?>
