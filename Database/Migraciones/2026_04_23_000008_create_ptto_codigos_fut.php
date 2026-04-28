<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS ptto_codigos_fut (
            id int(11) NOT NULL AUTO_INCREMENT,
            codigo varchar(100) NOT NULL,
            nombre varchar(100) NOT NULL,
            PRIMARY KEY (id)
        )";
        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS ptto_codigos_fut",[]);
    }
};
?>