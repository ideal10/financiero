    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE tesoegresosnomina_det ADD COLUMN IF NOT EXISTS meta varchar(200) not null", []);
    }

    public function down(){}
};
?>