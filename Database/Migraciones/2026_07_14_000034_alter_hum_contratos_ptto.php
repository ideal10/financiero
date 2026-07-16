    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE hum_contratos_ptto ADD COLUMN IF NOT EXISTS meta varchar(100) NOT NULL", []);
        $this->con->update("ALTER TABLE humnomina_det ADD COLUMN IF NOT EXISTS meta varchar(100) NOT NULL", []);
    }

    public function down(){}
};
?>