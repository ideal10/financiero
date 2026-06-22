    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE humnomina_det CHANGE diaslab diaslab int not null", []);
    }

    public function down(){}
};
?>