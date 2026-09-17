    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            ALTER TABLE ccp_registro_contrato 
            ADD COLUMN IF NOT EXISTS tipo_contrato_gobernacion int NOT NULL default '1',
            ADD COLUMN IF NOT EXISTS tipo_secop int NOT NULL default '4'
        ",[]);
    }

    public function down(){}
};
?>