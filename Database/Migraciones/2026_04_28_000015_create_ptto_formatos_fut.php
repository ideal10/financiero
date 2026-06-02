<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS ptto_formatos_fut (
            id int(11) NOT NULL AUTO_INCREMENT,
            codigo varchar(100) NOT NULL,
            nombre varchar(300) NOT NULL,
            fuentes text not null,
            PRIMARY KEY (id)
        )";
        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS ptto_formatos_fut",[]);
    }
};
?>