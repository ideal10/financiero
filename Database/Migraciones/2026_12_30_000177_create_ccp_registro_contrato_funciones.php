<?php
/**
 * Las funciones de cada contrato, una por renglón, que se escriben en el certificado de
 * contratos por tercero (Modules\Contratacion\CertificadoContratos\FuncionesContrato).
 */
return new class($con) extends Migration {
    public function up(){
        $this->schema->createTableIfNotExists('ccp_registro_contrato_funciones', [
            'registro_id' => 'INT NOT NULL',
            'funciones' => 'TEXT NOT NULL',
        ], ['primary' => 'registro_id']);
    }

    /** La tabla se queda: puede tener lo que escribió el personal. */
    public function down(){}
};
