<?php
/** @var Mysql $con */
/*
 * Tablas de Retención Documental (Modules\Mipg\GestionDocumental\Trd): cada
 * versión con las series y subseries de cada dependencia y sus tipos
 * documentales. La serie guarda el nombre de la dependencia porque
 * `planacareas` cambia y una versión aprobada no debe cambiar con ella.
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            CREATE TABLE IF NOT EXISTS gd_trd_version (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(150) NOT NULL,
                acto VARCHAR(200) NOT NULL DEFAULT '',
                fecha_acto DATE NULL DEFAULT NULL,
                acta_convalidacion VARCHAR(200) NOT NULL DEFAULT '',
                fecha_convalidacion DATE NULL DEFAULT NULL,
                rusd VARCHAR(100) NOT NULL DEFAULT '',
                fecha_rusd DATE NULL DEFAULT NULL,
                observaciones VARCHAR(1000) NOT NULL DEFAULT '',
                estado ENUM('borrador','vigente','historica') NOT NULL DEFAULT 'borrador',
                vigente_desde DATE NULL DEFAULT NULL,
                vigente_hasta DATE NULL DEFAULT NULL,
                revision INT NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ", []);
        $this->con->update("
            CREATE TABLE IF NOT EXISTS gd_trd_serie (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                version_id INT NOT NULL,
                dependencia INT NOT NULL,
                dependencia_nombre VARCHAR(150) NOT NULL,
                oficina VARCHAR(20) NOT NULL,
                codigo_serie VARCHAR(20) NOT NULL,
                serie VARCHAR(200) NOT NULL,
                codigo_subserie VARCHAR(20) NOT NULL DEFAULT '',
                subserie VARCHAR(200) NOT NULL DEFAULT '',
                soporte ENUM('fisico','electronico','hibrido') NOT NULL,
                anos_gestion SMALLINT NOT NULL,
                anos_central SMALLINT NOT NULL,
                disposicion ENUM('CT','S','E') NOT NULL,
                procedimiento TEXT NOT NULL,
                UNIQUE KEY gd_trd_serie_codigo (version_id, dependencia, codigo_serie, codigo_subserie),
                CONSTRAINT gd_trd_serie_version FOREIGN KEY (version_id) REFERENCES gd_trd_version (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ", []);
        $this->con->update("
            CREATE TABLE IF NOT EXISTS gd_trd_tipo (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                serie_id INT NOT NULL,
                orden INT NOT NULL,
                nombre VARCHAR(200) NOT NULL,
                CONSTRAINT gd_trd_tipo_serie FOREIGN KEY (serie_id) REFERENCES gd_trd_serie (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ", []);
    }

    public function down(){
        foreach (['gd_trd_tipo', 'gd_trd_serie', 'gd_trd_version'] as $tabla) {
            $this->con->update("DROP TABLE IF EXISTS {$tabla}", []);
        }
    }
};
