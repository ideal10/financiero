<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE IF EXISTS almgrupoinv CHANGE nombre nombre VARCHAR(100) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL",[]); 
    }

    public function down(){
        $this->con->update("ALTER TABLE IF EXISTS almgrupoinv CHANGE nombre nombre VARCHAR(50) CHARACTER SET latin1 COLLATE latin1_swedish_ci NOT NULL",[]);
    }
};
?>