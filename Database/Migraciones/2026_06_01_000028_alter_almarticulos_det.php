    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE almarticulos_det CHANGE id_det id_det INT NOT NULL AUTO_INCREMENT", []);
    }

    public function down(){
        $this->con->update("ALTER TABLE almarticulos_det CHANGE id_det id_det FLOAT NOT NULL", []);
    }
};
?>