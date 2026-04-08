    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE IF EXISTS humparametrosliquida ADD COLUMN IF NOT EXISTS retencion double not null",[]);
    }

    public function down(){
        $this->con->update("ALTER TABLE IF EXISTS humparametrosliquida DROP COLUMN IF EXISTS retencion",[]);
    }
};
?>