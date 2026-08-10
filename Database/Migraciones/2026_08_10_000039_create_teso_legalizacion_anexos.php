<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS teso_legalizacion_anexos (id INT NOT NULL AUTO_INCREMENT , consec_legalizacion INT NOT NULL , descripcion TEXT NOT NULL , anexo TEXT NOT NULL , PRIMARY KEY (id), INDEX (consec_legalizacion)) ENGINE = InnoDB";

        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS ayuda",[]);
    }
};
?>