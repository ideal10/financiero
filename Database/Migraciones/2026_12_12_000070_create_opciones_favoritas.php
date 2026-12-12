<?php
/**
 * opciones_favoritas: the menu options each user pinned on the home page
 * (principal/inicio). Keyed by opciones.id_opcion, which the menu sync on
 * login (Navegacion::update()) keeps stable. A favourite whose option is
 * gone or no longer allowed is skipped when the page is built, not deleted.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update(
            "CREATE TABLE IF NOT EXISTS opciones_favoritas (
                id_usuario INT(11) NOT NULL,
                id_opcion INT(11) NOT NULL,
                creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id_usuario, id_opcion)
            ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci",
            []
        );
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS opciones_favoritas", []);
    }
};
