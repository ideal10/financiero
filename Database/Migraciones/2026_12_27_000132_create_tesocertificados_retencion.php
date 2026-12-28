<?php
/**
 * Los certificados de retención que se expiden (Tesorería > Herramientas >
 * Certificados) y los documentos que certifica cada uno. Antes el PDF se armaba
 * con lo que mandaba el navegador y no quedaba constancia.
 *
 * `activo` vale 1 en los vigentes y NULL en los anulados: la llave única impide
 * dos certificados vigentes de lo mismo. Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update(
            "CREATE TABLE IF NOT EXISTS tesocertificados_retencion (
                id_certificado INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                fecha DATE NOT NULL,
                tipo CHAR(1) NOT NULL COMMENT 'tesoretenciones.destino: N, D o M',
                tercero VARCHAR(30) NOT NULL,
                digito_verificacion VARCHAR(2) NOT NULL DEFAULT '',
                nombre_tercero VARCHAR(400) NOT NULL,
                fecha_inicial DATE NOT NULL,
                fecha_final DATE NOT NULL,
                id_retencion INT NOT NULL DEFAULT 0 COMMENT 'tesoretenciones.id; 0, todas las del tipo',
                ciudad VARCHAR(100) NOT NULL DEFAULT '',
                valor DECIMAL(20,2) NOT NULL COMMENT 'Total retenido',
                estado CHAR(1) NOT NULL DEFAULT 'S' COMMENT 'S vigente, N anulado',
                usuario VARCHAR(20) NOT NULL DEFAULT '' COMMENT 'Documento de quien lo expide',
                activo TINYINT AS (IF(estado = 'S', 1, NULL)) STORED,
                UNIQUE KEY uk_certificado_vigente (tercero, tipo, fecha_inicial, fecha_final, id_retencion, activo),
                KEY idx_certificado_fecha (fecha)
            ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci",
            []
        );
        $this->con->update(
            "CREATE TABLE IF NOT EXISTS tesocertificados_retencion_det (
                id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                id_certificado INT NOT NULL,
                origen CHAR(1) NOT NULL COMMENT 'O obligación, E egreso, N egreso no presupuestal',
                documento INT NOT NULL,
                id_orden INT NOT NULL DEFAULT 0,
                fecha DATE NOT NULL,
                concepto VARCHAR(300) NOT NULL DEFAULT '',
                codigo VARCHAR(10) NOT NULL,
                nombre VARCHAR(150) NOT NULL,
                base DECIMAL(20,2) NOT NULL,
                valor DECIMAL(20,2) NOT NULL,
                KEY idx_certificado_det (id_certificado),
                KEY idx_certificado_det_orden (id_orden)
            ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci",
            []
        );
    }

    /** No se borran: son la constancia de lo que se certificó. */
    public function down(){}
};
