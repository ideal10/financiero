    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE tesopagoterceros_det 
        ADD COLUMN IF NOT EXISTS destino varchar(20) NOT NULL,
        ADD COLUMN IF NOT EXISTS consecutivo int NOT NULL",
        []);
    }

    public function down(){}
};
?>