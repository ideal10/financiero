    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            ALTER TABLE tesorecaudos 
            ADD COLUMN IF NOT EXISTS fecha_reversion DATE NULL AFTER estado, 
            ADD COLUMN IF NOT EXISTS concepto_reversion TEXT NULL AFTER fecha_reversion
        ",[]);
    }

    public function down(){}
};
?>