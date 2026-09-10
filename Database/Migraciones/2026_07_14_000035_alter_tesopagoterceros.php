    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE tesopagoterceros ADD COLUMN IF NOT EXISTS desde date NOT NULL",[]);
        $this->con->update("ALTER TABLE tesopagoterceros ADD COLUMN IF NOT EXISTS hasta date NOT NULL",[]);
    }

    public function down(){}
};
?>