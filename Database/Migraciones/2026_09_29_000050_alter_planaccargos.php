    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("
            ALTER TABLE planaccargos
            ADD COLUMN IF NOT EXISTS tipo varchar(6) DEFAULT '0' NOT NULL,
            ADD COLUMN IF NOT EXISTS grado SMALLINT(6) NOT NULL
        ",[]);
    }

    public function down(){}
};
?>