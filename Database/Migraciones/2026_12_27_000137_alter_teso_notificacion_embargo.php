<?php
/**
 * Lo que dice el oficio de un embargo (Tesorería > Herramientas > Notificación
 * de embargo): quién lo ordena, sus números y hasta cuánto; quién lo registró, y
 * por qué se levantó o se reactivó. Las notificaciones que ya estaban quedan con esos datos
 * en blanco. Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const TABLE = 'teso_notificacion_embargo';

    private const COLUMNS = [
        'entidad' => "VARCHAR(200) NOT NULL DEFAULT '' COMMENT 'Juzgado o entidad que lo ordena'",
        'oficio' => "VARCHAR(50) NOT NULL DEFAULT ''",
        'proceso' => "VARCHAR(50) NOT NULL DEFAULT '' COMMENT 'Radicado del proceso'",
        'limite' => "DECIMAL(20,2) NOT NULL DEFAULT 0 COMMENT 'Hasta cuánto; 0, no lo dice'",
        'usuario' => "VARCHAR(20) NOT NULL DEFAULT '' COMMENT 'Documento de quien lo registró'",
        'causa_estado' => "VARCHAR(400) NOT NULL DEFAULT '' COMMENT 'Por qué se levantó o se reactivó'",
        'fecha_estado' => 'DATETIME NULL',
    ];

    public function up(){
        foreach (self::COLUMNS as $column => $definition) {
            if (!$this->schema->columnExists(self::TABLE, $column)) {
                $this->con->update('ALTER TABLE '.self::TABLE." ADD COLUMN {$column} {$definition}", []);
            }
        }
    }

    /** No se borran: son lo que se registró de cada oficio. */
    public function down(){}
};
