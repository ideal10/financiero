<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS ptto_fuentes_fut_det (
            id int(11) NOT NULL AUTO_INCREMENT,
            cuipo int NOT NULL,
            fuente_id int NOT NULL,
            PRIMARY KEY (id),
            FOREIGN KEY (fuente_id) REFERENCES ptto_fuentes_fut (id) 
            ON UPDATE CASCADE
            ON DELETE CASCADE
        )";
        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS ptto_fuentes_fut_det",[]);
    }
};
?>