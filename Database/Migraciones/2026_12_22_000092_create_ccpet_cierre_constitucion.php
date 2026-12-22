<?php

/**
 * Las cuentas por pagar y las reservas de apropiación constituidas al cierre
 * de una vigencia (Modules\Presupuesto\ConstitucionCierre). El detalle guarda
 * cada rubro del RP como estaba al constituir: el documento no cambia si
 * después cambia el RP.
 *
 * @var Mysql $con
 */
return new class ($con) extends Migration {
    public function up()
    {
        $this->con->update("
            CREATE TABLE IF NOT EXISTS ccpet_cierre_constitucion (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                tipo VARCHAR(1) NOT NULL COMMENT 'C cuentas por pagar, R reservas de apropiación',
                vigencia VARCHAR(4) NOT NULL COMMENT 'la que se cierra',
                consecutivo INT NOT NULL,
                fecha DATE NOT NULL,
                tipo_acto TINYINT NOT NULL,
                numero_acto VARCHAR(50) NOT NULL,
                concepto VARCHAR(1000) NOT NULL,
                motivo_extemporanea VARCHAR(500) NOT NULL DEFAULT '',
                ordenador VARCHAR(150) NOT NULL,
                ordenador_cargo VARCHAR(150) NOT NULL,
                responsable VARCHAR(150) NOT NULL,
                responsable_cargo VARCHAR(150) NOT NULL,
                valor DOUBLE NOT NULL DEFAULT 0,
                estado VARCHAR(1) NOT NULL DEFAULT 'S' COMMENT 'S activa, N anulada',
                motivo_anulacion VARCHAR(500) NOT NULL DEFAULT '',
                usuario_id INT NOT NULL DEFAULT 0,
                creada DATETIME NULL DEFAULT NULL,
                UNIQUE KEY uq_cierre_constitucion (tipo, vigencia, consecutivo)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ", []);
        $this->con->update("
            CREATE TABLE IF NOT EXISTS ccpet_cierre_constitucion_det (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                constitucion_id INT NOT NULL,
                llave VARCHAR(40) NOT NULL COMMENT 'sha1 del RP y su rubro',
                rp VARCHAR(20) NOT NULL,
                cdp VARCHAR(20) NOT NULL DEFAULT '',
                fecha_rp DATE NULL DEFAULT NULL,
                documento VARCHAR(30) NOT NULL DEFAULT '',
                tercero VARCHAR(300) NOT NULL DEFAULT '',
                objeto TEXT NOT NULL,
                contrato VARCHAR(50) NOT NULL DEFAULT '',
                rubro VARCHAR(300) NOT NULL,
                descripcion TEXT NOT NULL,
                cuenta VARCHAR(50) NOT NULL DEFAULT '',
                bpim VARCHAR(50) NOT NULL DEFAULT '',
                indicador VARCHAR(50) NOT NULL DEFAULT '',
                meta VARCHAR(200) NOT NULL DEFAULT '',
                cpc VARCHAR(50) NOT NULL DEFAULT '',
                fuente VARCHAR(50) NOT NULL DEFAULT '',
                dependencia VARCHAR(20) NOT NULL DEFAULT '',
                vigencia_gasto VARCHAR(10) NOT NULL DEFAULT '',
                medio_pago VARCHAR(5) NOT NULL DEFAULT '',
                compromiso DOUBLE NOT NULL DEFAULT 0,
                obligacion DOUBLE NOT NULL DEFAULT 0,
                pago DOUBLE NOT NULL DEFAULT 0,
                valor DOUBLE NOT NULL DEFAULT 0,
                soporte VARCHAR(500) NOT NULL DEFAULT '',
                anticipo TINYINT NOT NULL DEFAULT 0,
                justificacion VARCHAR(500) NOT NULL DEFAULT '',
                KEY ix_cierre_constitucion_det (constitucion_id),
                KEY ix_cierre_constitucion_llave (llave)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ", []);
    }

    public function down()
    {
        $this->con->update("DROP TABLE IF EXISTS ccpet_cierre_constitucion_det", []);
        $this->con->update("DROP TABLE IF EXISTS ccpet_cierre_constitucion", []);
    }
};
