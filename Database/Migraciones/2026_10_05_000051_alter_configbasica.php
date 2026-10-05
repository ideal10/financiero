    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            ALTER TABLE configbasica
            ADD COLUMN IF NOT EXISTS meta tinyint NOT NULL default 1
        ",[]);
    }

    public function down(){}
};
?>