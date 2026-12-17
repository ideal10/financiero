<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            ALTER TABLE cuentasingresosccpet
            ADD COLUMN IF NOT EXISTS cpc tinyint NOT NULL DEFAULT 0
        ", []);
    }

    public function down(){
        $this->con->update("
            ALTER TABLE cuentasingresosccpet
            DROP COLUMN IF EXISTS cpc
        ", []);
    }
};
?>