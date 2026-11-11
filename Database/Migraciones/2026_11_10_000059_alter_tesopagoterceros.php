    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE tesopagoterceros
            ADD COLUMN IF NOT EXISTS diferencia double NOT NULL",[0]);
    }

    public function down(){}
};
?>