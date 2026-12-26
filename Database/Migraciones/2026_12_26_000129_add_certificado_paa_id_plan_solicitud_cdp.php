<?php
/**
 * El certificado del plan anual de adquisiciones (inve_certificado_paa.id) con
 * el que se soporta una solicitud de CDP por contrato; 0 si es por acto
 * administrativo. Las solicitudes que ya había quedan en 0: solo se registró
 * el código del plan (id_paa), no el certificado.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const TABLE = 'plan_solicitud_cdp';

    public function up(){
        $this->schema->addColumnIfNotExists(self::TABLE, 'certificado_paa_id', 'INT(11) NOT NULL DEFAULT 0');
        $this->schema->addIndexIfNotExists(self::TABLE, 'idx_solicitud_cdp_certificado_paa', ['certificado_paa_id']);
    }

    public function down(){}
};
