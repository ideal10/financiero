<?php
/**
 * El historial de cargos de un contrato laboral (docs/es/gestion-humana/contratos.md): cada
 * contrato queda con el que tiene desde su ingreso y, si una renovación se lo cambió, con el de
 * la renovación. Las renovaciones y los retiros guardan además lo que hace falta para
 * deshacerlos: la cuenta bancaria que había y el último renglón de preliquidación.
 *
 * En hum_contratos_cargos, `motivo` es un Modules\GestionHumana\Contrato\MotivoCargo;
 * `novedad_id` y `linea_nomina`, la última novedad y el último hum_novedadespagos.id que había al
 * registrarlo.
 *
 * Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE hum_contratos_novedades ADD COLUMN IF NOT EXISTS banco_anterior VARCHAR(10) NULL COMMENT 'Al renovar, el que tenía el contrato',
            ADD COLUMN IF NOT EXISTS cuenta_anterior VARCHAR(50) NULL COMMENT 'Al renovar, la que tenía el contrato',
            ADD COLUMN IF NOT EXISTS linea_nomina BIGINT NULL COMMENT 'El último hum_novedadespagos.id al registrarla'", []);
        $this->schema->createTableIfNotExists('hum_contratos_cargos', [
            'id' => ['type' => 'id'],
            'contrato_id' => 'INT NOT NULL',
            'cargo_id' => 'INT NOT NULL',
            'motivo' => 'VARCHAR(20) NOT NULL',
            'desde' => 'DATE NOT NULL',
            'hasta' => 'DATE NULL',
            'acto_numero' => "VARCHAR(50) NOT NULL DEFAULT ''",
            'acto_fecha' => 'DATE NULL',
            'novedad_id' => 'INT NOT NULL DEFAULT 0',
            'linea_nomina' => 'BIGINT NULL',
            'creado' => 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
        ], ['indexes' => ['idx_cargo_contrato' => ['contrato_id']]]);

        $this->con->update("INSERT INTO hum_contratos_cargos (contrato_id, cargo_id, motivo, desde)
            SELECT c.id, c.cargo_id, 'ingreso', DATE(c.fecha_inicial) FROM hum_contratos c WHERE NOT EXISTS (SELECT 1 FROM hum_contratos_cargos h WHERE h.contrato_id = c.id)", []);
        $this->con->update("INSERT INTO hum_contratos_cargos (contrato_id, cargo_id, motivo, desde, novedad_id)
            SELECT c.id, r.cargo_id, 'renovacion', DATE(r.fecha_inicial), r.novedad_id FROM hum_contratos c
            JOIN hum_contratos_renovacion r ON r.id = (SELECT x.id FROM hum_contratos_renovacion x JOIN hum_contratos_novedades n ON n.id = x.novedad_id WHERE n.contrato_id = c.id ORDER BY n.id DESC, x.id DESC LIMIT 1)
            WHERE r.cargo_id <> c.cargo_id AND c.estado <> 'ACTIVO' AND (SELECT COUNT(*) FROM hum_contratos_cargos h WHERE h.contrato_id = c.id) = 1", []);
        $this->con->update("UPDATE hum_contratos_cargos i JOIN hum_contratos_cargos r ON r.contrato_id = i.contrato_id AND r.motivo = 'renovacion'
            SET i.hasta = GREATEST(i.desde, r.desde - INTERVAL 1 DAY) WHERE i.motivo = 'ingreso' AND i.hasta IS NULL", []);
    }

    /** Las tablas se quedan: pueden tener cambios de cargo. */
    public function down(){}
};
