    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            ALTER TABLE adm_documentos_firmados_det
            ADD COLUMN IF NOT EXISTS orden INT DEFAULT 0 NOT NULL
        ",[]);
    }

    public function down(){}
};
?>