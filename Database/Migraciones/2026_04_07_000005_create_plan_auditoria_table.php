<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS plan_auditoria (
        id int(11) NOT NULL AUTO_INCREMENT,
        plan_funciones_id int(11) NOT NULL,
        nombre varchar(255) NOT NULL,
        accion text NOT NULL,
        cedula varchar(15) NOT NULL,
        usuario varchar(25) NOT NULL,
        ip varchar(30) NOT NULL,
        fecha_hora datetime DEFAULT current_timestamp(),
        consecutivo varchar(30) NOT NULL,
        PRIMARY KEY (id)
        )";
        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS plan_auditoria",[]);
    }
};
?>