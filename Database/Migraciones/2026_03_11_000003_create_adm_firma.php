<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS adm_firma (
        id int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
        nombre varchar(200) NOT NULL,
        modulo_id int(11) NOT NULL,
        estado tinyint(4) NOT NULL DEFAULT 1,
        fecha date NOT NULL)";
        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS adm_firma",[]);
    }
};
?>