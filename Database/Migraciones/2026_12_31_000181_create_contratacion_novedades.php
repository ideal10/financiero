<?php
/**
 * Lo que le pasa a un contrato después de registrarlo: acta de inicio,
 * suspensiones, prórrogas, cesiones, pólizas, informes de supervisión,
 * terminación y liquidación (Modules\Contratacion\Seguimiento\Novedad).
 */
return new class($con) extends Migration {
    public function up(){
        $this->schema->createTableIfNotExists('contratacion_novedades', [
            'id' => ['type' => 'id'],
            'registro_id' => 'INT NOT NULL',
            'tipo' => 'VARCHAR(20) NOT NULL',
            'fecha' => 'DATE NOT NULL',
            'descripcion' => 'TEXT NOT NULL',
            'numero' => "VARCHAR(200) NOT NULL DEFAULT ''",
            'hasta' => 'DATE NULL',
            'parte' => "VARCHAR(200) NOT NULL DEFAULT ''",
            'valor' => 'DECIMAL(18,2) NULL',
            'avance' => 'DECIMAL(5,2) NULL',
            'archivo' => "VARCHAR(200) NOT NULL DEFAULT ''",
            'estado' => "CHAR(1) NOT NULL DEFAULT 'S'",
            'creado_por' => "VARCHAR(100) NOT NULL DEFAULT ''",
            'creado_en' => 'DATETIME NOT NULL',
            'anulado_por' => "VARCHAR(100) NOT NULL DEFAULT ''",
            'anulado_en' => 'DATETIME NULL',
            'motivo_anulacion' => "VARCHAR(500) NOT NULL DEFAULT ''",
        ], ['indexes' => ['idx_contratacion_novedades_registro' => ['registro_id']]]);
    }

    /** La tabla se queda: puede tener lo que registró el personal. */
    public function down(){}
};
