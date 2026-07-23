    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE contrasolicitudproyecto ADD COLUMN IF NOT EXISTS solicitud_id int NOT NULL",[]);
        $this->con->update("ALTER TABLE contrasolicitudproyecto ADD COLUMN IF NOT EXISTS pdt_id date NOT NULL",[]);
    }

    public function down(){}
};
?>