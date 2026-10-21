    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            ALTER TABLE tesorecaudotransferencialiquidar
            ADD COLUMN IF NOT EXISTS fecha_reversion DATE DEFAULT NULL NULL,
            ADD COLUMN IF NOT EXISTS concepto_reversion TEXT DEFAULT NULL NULL
        ",[]);
    }

    public function down(){}
};
?>