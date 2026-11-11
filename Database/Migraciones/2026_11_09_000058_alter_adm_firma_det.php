    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE adm_firma_det
            ADD COLUMN IF NOT EXISTS cargo varchar(200) NOT NULL",[0]);
    }

    public function down(){}
};
?>