<?php
/**
 * La vigencia de los items de un registro de contrato. El consecutivo
 * (`codigo`) empieza en 1 cada año y los items solo se enlazaban por él: los
 * del registro 7 de un año y los del 7 del siguiente eran los mismos.
 *
 * Cada item toma la vigencia del registro de su consecutivo. Si ya hay
 * registros de varios años con ese consecutivo, la del más reciente: la
 * pantalla anterior borraba los items del consecutivo al crear, así que los
 * que quedaron son los del último. Un item sin registro queda sin vigencia.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        if (!$this->con->select("SHOW COLUMNS FROM ccp_registro_contrato_det LIKE 'vigencia'")) {
            $this->con->update("ALTER TABLE ccp_registro_contrato_det ADD COLUMN vigencia VARCHAR(5) NOT NULL COMMENT 'ccp_registro_contrato.vigencia' AFTER codigo", []);
        }
        if (!$this->con->select("SHOW INDEX FROM ccp_registro_contrato_det WHERE Key_name = 'idx_registro_contrato_det_codigo_vigencia'")) {
            $this->con->update('ALTER TABLE ccp_registro_contrato_det ADD KEY idx_registro_contrato_det_codigo_vigencia (codigo, vigencia)', []);
        }
        $this->con->update("UPDATE ccp_registro_contrato_det det
            INNER JOIN (SELECT codigo, MAX(vigencia) AS vigencia FROM ccp_registro_contrato GROUP BY codigo) cab ON cab.codigo = det.codigo
            SET det.vigencia = cab.vigencia
            WHERE det.vigencia = ''", []);
    }

    public function down(){}
};
