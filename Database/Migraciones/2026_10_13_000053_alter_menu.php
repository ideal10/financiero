    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE modulos
            ADD COLUMN IF NOT EXISTS llave varchar(200) NOT NULL",[0]);
        $this->con->update("ALTER TABLE niveles
            ADD COLUMN IF NOT EXISTS llave varchar(200) NOT NULL",[0]);
        $this->con->update("ALTER TABLE opciones
            ADD COLUMN IF NOT EXISTS llave varchar(200) NOT NULL",[0]);
    }

    public function down(){}
};
?>