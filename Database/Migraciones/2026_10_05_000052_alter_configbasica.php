    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql= "UPDATE configbasica SET meta = ?";
        $this->con->update($sql,[0]);
    }

    public function down(){}
};
?>