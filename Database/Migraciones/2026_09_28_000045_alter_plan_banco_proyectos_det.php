    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            ALTER TABLE plan_banco_proyectos_det 
            ADD COLUMN IF NOT EXISTS vigencia varchar(4) NOT NULL
        ",[]);
    }

    public function down(){}
};
?>