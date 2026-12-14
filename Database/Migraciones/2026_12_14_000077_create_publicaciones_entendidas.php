<?php
/**
 * publicaciones_entendidas: the urgent publications each user acknowledged
 * ("Entendido") in the home page's announcement, so it is not shown to them
 * again; they stay listed in the home page's Publicaciones panel. origen is
 * the publication's source (general, from ideal-10.com, or entidad, the
 * entity's own publicaciones) and id_publicacion its id there.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update(
            "CREATE TABLE IF NOT EXISTS publicaciones_entendidas (
                id_usuario INT(11) NOT NULL,
                origen VARCHAR(20) NOT NULL,
                id_publicacion INT(11) NOT NULL,
                creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id_usuario, origen, id_publicacion)
            ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci",
            []
        );
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS publicaciones_entendidas", []);
    }
};
