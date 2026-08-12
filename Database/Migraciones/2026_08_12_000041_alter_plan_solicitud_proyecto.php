    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            ALTER TABLE plan_solicitud_proyectos_cab 
            ADD COLUMN IF NOT EXISTS numero_vigencia_futura TEXT NOT NULL, 
            ADD COLUMN IF NOT EXISTS objeto_vigencia_futura TEXT NOT NULL,
            ADD COLUMN IF NOT EXISTS total_vigencia_futura double NOT NULL
        ",[]);
    }

    public function down(){}
};
?>