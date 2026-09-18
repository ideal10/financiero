    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            ALTER TABLE ccp_registro_contrato 
            ADD COLUMN IF NOT EXISTS cesion_contrato varchar(50) NOT NULL
        ",[]);
    }

    public function down(){}
};
?>