    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            ALTER TABLE configbasica 
            ADD COLUMN IF NOT EXISTS pdf_factura int NOT NULL DEFAULT 0
        ",[]);
    }

    public function down(){}
};
?>