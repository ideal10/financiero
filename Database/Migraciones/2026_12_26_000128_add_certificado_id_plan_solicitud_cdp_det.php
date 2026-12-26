<?php
/**
 * De qué certificado de proyecto (contrasolicitudproyecto.codigo) sale cada
 * rubro de una solicitud de CDP; 0 si de ninguno. Las solicitudes que ya había
 * quedan en 0: no se registró de cuál salieron.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const TABLE = 'plan_solicitud_cdp_det';

    public function up(){
        $this->schema->addColumnIfNotExists(self::TABLE, 'certificado_id', 'INT(11) NOT NULL DEFAULT 0');
        $this->schema->addIndexIfNotExists(self::TABLE, 'idx_solicitud_cdp_det_certificado', ['certificado_id']);
    }

    public function down(){}
};
