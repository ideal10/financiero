<?php
/**
 * El empleado que hace la solicitud del PAA y la firma, con el nombre y el
 * cargo que tenía al guardarla. Las anteriores quedan sin él: su PDF deja el
 * espacio para firmar a mano.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE inve_solicitud_paa
            ADD COLUMN IF NOT EXISTS solicitante_documento VARCHAR(20) NOT NULL DEFAULT '' COMMENT 'terceros.cedulanit del empleado que solicita',
            ADD COLUMN IF NOT EXISTS solicitante_nombre VARCHAR(250) NOT NULL DEFAULT '',
            ADD COLUMN IF NOT EXISTS solicitante_cargo_id INT NOT NULL DEFAULT 0 COMMENT 'planaccargos.codcargo',
            ADD COLUMN IF NOT EXISTS solicitante_cargo VARCHAR(250) NOT NULL DEFAULT ''", []);
    }

    // No se quitan: se perdería quién hizo cada solicitud.
    public function down(){}
};
