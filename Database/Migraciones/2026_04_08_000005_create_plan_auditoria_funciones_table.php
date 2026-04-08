<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE plan_funciones (
        id int(11) NOT NULL AUTO_INCREMENT,
        nombre varchar(50) NOT NULL,
        PRIMARY KEY (id)
        )";
        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS plan_funciones",[]);
    }
};
?>