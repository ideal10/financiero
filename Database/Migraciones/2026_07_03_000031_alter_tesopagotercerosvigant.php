    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE tesopagotercerosvigant ADD COLUMN IF NOT EXISTS modopago enum('CSF','SSF') NOT NULL", []);
        $this->con->update("ALTER TABLE tesopagotercerosvigant ADD COLUMN IF NOT EXISTS mediopago varchar(3) NOT NULL", []);
        $this->con->update("ALTER TABLE tesopagotercerosvigant ADD COLUMN IF NOT EXISTS numero_resolucion varchar(100) NOT NULL", []);
        $this->con->update("ALTER TABLE tesopagotercerosvigant ADD COLUMN IF NOT EXISTS fecha_resolucion DATE NOT NULL", []);
        $this->con->update("ALTER TABLE tesopagotercerosvigant ADD COLUMN IF NOT EXISTS archivo varchar(100) NOT NULL", []);
    }

    public function down(){}
};
?>