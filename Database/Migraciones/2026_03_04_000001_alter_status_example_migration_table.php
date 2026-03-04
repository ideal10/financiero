<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->select("ALTER TABLE IF EXISTS example_table ADD COLUMN status tinyint not null");
    }

    public function down(){
        $this->con->select("ALTER TABLE IF EXISTS example_table DROP COLUMN IF EXISTS status");
    }
};
?>