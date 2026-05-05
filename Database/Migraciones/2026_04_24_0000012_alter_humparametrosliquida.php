    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE humparametrosliquida ADD COLUMN IF NOT EXISTS salario_retroactivo varchar(4) NOT NULL, ADD COLUMN IF NOT EXISTS sub_alimentacion_retroactivo varchar(4) NOT NULL, ADD COLUMN IF NOT EXISTS aux_transporte_retroactivo varchar(4) NOT NULL", []);
    }

    public function down(){
        $this->con->update("ALTER TABLE humparametrosliquida DROP COLUMN IF EXISTS salario_retroactivo, DROP COLUMN IF EXISTS sub_alimentacion_retroactivo, DROP COLUMN IF EXISTS aux_transporte_retroactivo", []);
    }
};
?>