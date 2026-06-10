<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS ayuda (
            id int NOT NULL AUTO_INCREMENT,
            modulo_id int not null,
            titulo varchar(300) not null,
            ruta varchar(300) not null,
            descripcion text not null,
            estado enum('S','N') not null default 'S',
            PRIMARY KEY (id),
            INDEX modulo_id(modulo_id)
        )";

        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS ayuda",[]);
    }
};
?>