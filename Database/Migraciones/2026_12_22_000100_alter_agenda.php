<?php
/**
 * La agenda (Modules\Planeacion\Agenda): cada evento recibe un id, y se
 * agregan el lugar, el enlace, el aviso en minutos antes de empezar y la
 * serie de los eventos que se repiten. `agenda_invitados` guarda a quién se
 * invitó y qué contestó. `fechaverificacion` (el último aviso mostrado)
 * queda vacía mientras no se haya avisado.
 *
 * El aviso de los eventos ya guardados sale de `tiempoalerta`
 * ("meses:días"): un mes cuenta como 30 días, y "0:0", el mismo día, queda
 * en una hora antes.
 *
 * Correrla otra vez no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $isNew = empty($this->con->select_all("SHOW COLUMNS FROM agenda LIKE 'aviso_minutos'"));
        $this->con->update(
            "ALTER TABLE agenda
                ADD COLUMN IF NOT EXISTS id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST,
                ADD COLUMN IF NOT EXISTS lugar VARCHAR(200) CHARACTER SET utf8 NOT NULL DEFAULT '',
                ADD COLUMN IF NOT EXISTS enlace VARCHAR(500) CHARACTER SET utf8 NOT NULL DEFAULT '',
                ADD COLUMN IF NOT EXISTS aviso_minutos INT(11) NULL DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS serie INT(11) NULL DEFAULT NULL,
                MODIFY COLUMN fechaverificacion DATETIME NULL DEFAULT NULL,
                ADD INDEX IF NOT EXISTS agenda_usuario_fecha (usrecibe, fechaevento),
                ADD INDEX IF NOT EXISTS agenda_serie (serie)",
            []
        );
        $this->con->update("ALTER TABLE alertasdiarias MODIFY COLUMN fechaverificacion DATETIME NULL DEFAULT NULL", []);
        $this->con->update("UPDATE agenda SET fechaverificacion = NULL WHERE fechaverificacion < '1000-01-01'", []);
        $this->con->update("UPDATE alertasdiarias SET fechaverificacion = NULL WHERE fechaverificacion < '1000-01-01'", []);
        if ($isNew) {
            $this->con->update(
                "UPDATE agenda SET aviso_minutos = GREATEST(60, (SUBSTRING_INDEX(tiempoalerta, ':', 1) * 30 + SUBSTRING_INDEX(tiempoalerta, ':', -1)) * 1440)
                 WHERE tiempoalerta REGEXP '^[0-9]+:[0-9]+$'",
                []
            );
        }
        $this->con->update(
            "CREATE TABLE IF NOT EXISTS agenda_invitados (
                id INT(11) NOT NULL AUTO_INCREMENT,
                agenda_id INT(11) NOT NULL,
                documento VARCHAR(30) NOT NULL,
                respuesta ENUM('pendiente','aceptada','rechazada') NOT NULL DEFAULT 'pendiente',
                respondido DATETIME NULL DEFAULT NULL,
                invitacion_avisada DATETIME NULL DEFAULT NULL,
                avisado DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY agenda_invitado (agenda_id, documento),
                KEY agenda_invitados_documento (documento)
            ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci",
            []
        );
    }

    /* No se revierte: se perderían los invitados, los lugares y las series. */
    public function down(){}
};
