    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            ALTER TABLE auditoria 
            ADD COLUMN IF NOT EXISTS detalle TEXT NOT NULL
        ",[]);
    }

    public function down(){}
};
?>