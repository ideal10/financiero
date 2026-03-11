<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE IF EXISTS example_table ADD COLUMN IF NOT EXISTS status tinyint not null",[]);
    }

    public function down(){
        $this->con->update("ALTER TABLE IF EXISTS example_table DROP COLUMN IF EXISTS status",[]);
    }
};
?>