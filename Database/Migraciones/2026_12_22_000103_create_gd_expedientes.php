<?php
/** @var Mysql $con */
/*
 * Ubicaciones de archivo y expedientes físicos, electrónicos e híbridos
 * (Modules\Mipg\GestionDocumental). El expediente copia el código y el nombre
 * de su serie, y al cerrarse los años y la disposición de la TRD de ese día:
 * los años cuentan desde el cierre.
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            CREATE TABLE IF NOT EXISTS gd_ubicacion (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                padre_id INT NOT NULL DEFAULT 0,
                archivo ENUM('gestion','central') NOT NULL,
                tipo ENUM('deposito','estante','entrepano','caja') NOT NULL,
                codigo VARCHAR(20) NOT NULL,
                nombre VARCHAR(100) NOT NULL DEFAULT '',
                estado VARCHAR(1) NOT NULL DEFAULT 'S',
                UNIQUE KEY gd_ubicacion_codigo (archivo, padre_id, tipo, codigo)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ", []);
        $this->con->update("
            CREATE TABLE IF NOT EXISTS gd_expediente (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                vigencia SMALLINT NOT NULL,
                numero INT NOT NULL,
                serie_id INT NOT NULL,
                codigo VARCHAR(70) NOT NULL,
                serie_nombre VARCHAR(410) NOT NULL,
                dependencia INT NOT NULL,
                dependencia_nombre VARCHAR(150) NOT NULL,
                asunto VARCHAR(300) NOT NULL,
                tercero VARCHAR(50) NOT NULL DEFAULT '',
                soporte ENUM('fisico','electronico','hibrido') NOT NULL,
                acceso ENUM('publica','clasificada','reservada') NOT NULL DEFAULT 'publica',
                acceso_motivo VARCHAR(300) NOT NULL DEFAULT '',
                ubicacion_id INT NULL DEFAULT NULL,
                carpeta VARCHAR(20) NOT NULL DEFAULT '',
                observaciones VARCHAR(1000) NOT NULL DEFAULT '',
                fecha_apertura DATE NOT NULL,
                fecha_cierre DATE NULL DEFAULT NULL,
                estado ENUM('abierto','cerrado','eliminado') NOT NULL DEFAULT 'abierto',
                etapa ENUM('gestion','central','historico') NOT NULL DEFAULT 'gestion',
                anos_gestion SMALLINT NULL DEFAULT NULL,
                anos_central SMALLINT NULL DEFAULT NULL,
                disposicion ENUM('CT','S','E') NULL DEFAULT NULL,
                gestion_hasta DATE NULL DEFAULT NULL,
                central_hasta DATE NULL DEFAULT NULL,
                indice_sha256 CHAR(64) NOT NULL DEFAULT '',
                creado_por VARCHAR(50) NOT NULL,
                revision INT NOT NULL DEFAULT 1,
                UNIQUE KEY gd_expediente_numero (vigencia, numero),
                KEY gd_expediente_dependencia (dependencia, estado),
                KEY gd_expediente_retencion (etapa, estado, gestion_hasta, central_hasta),
                CONSTRAINT gd_expediente_serie FOREIGN KEY (serie_id) REFERENCES gd_trd_serie (id),
                CONSTRAINT gd_expediente_ubicacion FOREIGN KEY (ubicacion_id) REFERENCES gd_ubicacion (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ", []);
        $this->con->update("
            CREATE TABLE IF NOT EXISTS gd_documento (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                expediente_id INT NOT NULL,
                orden INT NOT NULL,
                tipo VARCHAR(200) NOT NULL,
                nombre VARCHAR(300) NOT NULL,
                fecha DATE NOT NULL,
                soporte ENUM('fisico','electronico') NOT NULL,
                folios INT NOT NULL DEFAULT 0,
                archivo VARCHAR(200) NOT NULL DEFAULT '',
                archivo_nombre VARCHAR(200) NOT NULL DEFAULT '',
                formato VARCHAR(100) NOT NULL DEFAULT '',
                tamano BIGINT NOT NULL DEFAULT 0,
                sha256 CHAR(64) NOT NULL DEFAULT '',
                origen VARCHAR(30) NOT NULL DEFAULT '',
                origen_ref VARCHAR(100) NOT NULL DEFAULT '',
                registrado_por VARCHAR(50) NOT NULL,
                registrado_en DATETIME NOT NULL,
                retirado_motivo VARCHAR(300) NOT NULL DEFAULT '',
                UNIQUE KEY gd_documento_orden (expediente_id, orden),
                KEY gd_documento_origen (origen, origen_ref),
                CONSTRAINT gd_documento_expediente FOREIGN KEY (expediente_id) REFERENCES gd_expediente (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ", []);
        $this->con->update("
            CREATE TABLE IF NOT EXISTS gd_expediente_acceso (
                expediente_id INT NOT NULL,
                funcionario VARCHAR(50) NOT NULL,
                otorgado_por VARCHAR(50) NOT NULL,
                otorgado_en DATETIME NOT NULL,
                PRIMARY KEY (expediente_id, funcionario),
                CONSTRAINT gd_expediente_acceso_expediente FOREIGN KEY (expediente_id) REFERENCES gd_expediente (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ", []);
    }

    public function down(){
        foreach (['gd_expediente_acceso', 'gd_documento', 'gd_expediente', 'gd_ubicacion'] as $tabla) {
            $this->con->update("DROP TABLE IF EXISTS {$tabla}", []);
        }
    }
};
