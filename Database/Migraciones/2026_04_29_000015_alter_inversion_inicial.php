    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE ccpproyectospresupuesto_presupuesto ADD COLUMN IF NOT EXISTS sectorial_gasto varchar(25) NOT NULL DEFAULT '0'", []);
    }

    public function down(){
        $this->con->update("ALTER TABLE ccpproyectospresupuesto_presupuesto DROP COLUMN IF EXISTS sectorial_gasto", []);
    }
};
?>