<?php
/**
 * publicaciones: the entity's own publications for the home page, written
 * at Herramientas MIPG › Procesos › Publicaciones and seen only by its users
 * (App\Home\Publications\EntityPublicationRepository). They show while
 * estado = 'S' and between fecha_publicacion and fecha_fin (inclusive; no
 * end date keeps one up). An urgent one (importancia) is also announced
 * when a user logs in. contenido is Markdown; imagen is the cover's path
 * in the uploads zone. UTF-8, since the editor's text goes beyond latin1.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update(
            "CREATE TABLE IF NOT EXISTS publicaciones (
                id INT(11) NOT NULL AUTO_INCREMENT,
                titulo VARCHAR(200) NOT NULL,
                contenido MEDIUMTEXT NULL,
                imagen VARCHAR(255) NULL,
                enlace VARCHAR(500) NULL,
                fecha_publicacion DATE NOT NULL,
                fecha_fin DATE NULL,
                importancia ENUM('normal','important','urgent') NOT NULL DEFAULT 'normal',
                estado ENUM('S','N') NOT NULL DEFAULT 'S',
                creado_por VARCHAR(30) NOT NULL,
                creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                actualizado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY publicaciones_vigentes (estado, fecha_publicacion)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci",
            []
        );
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS publicaciones", []);
    }
};
