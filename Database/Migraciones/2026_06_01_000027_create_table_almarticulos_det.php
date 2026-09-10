<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS almarticulos_det (
            id_det INT(11) NOT NULL AUTO_INCREMENT,
            articulo varchar(30) NOT NULL,
            unidad varchar(50) NOT NULL,
            factor DOUBLE NOT NULL,
            principal INT(11),
            PRIMARY KEY (id_det),
            INDEX(articulo)
        )
        "; 
        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS almarticulos_det",[]);
    }
};
?>