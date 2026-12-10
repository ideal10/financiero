<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("DROP TABLE IF EXISTS magalycastrogranda", []);
        $this->con->update("DROP TABLE IF EXISTS Magalycastrogranda", []);
    }

    public function down(){}
};
?>