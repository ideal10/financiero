<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS ptto_formatos_fut_det (
            id int(11) NOT NULL AUTO_INCREMENT,
            bpin varchar(200) NOT NULL,
            indicador varchar(200) NOT NULL,
            meta varchar(200) NOT NULL,
            cuenta varchar(200) NOT NULL,
            codigo_fut int NOT NULL,
            formato_id int NOT NULL,
            PRIMARY KEY (id),
            FOREIGN KEY (formato_id) REFERENCES ptto_formatos_fut (id) 
            ON UPDATE CASCADE
            ON DELETE CASCADE
        )";
        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS ptto_formatos_fut_det",[]);
    }
};
?>