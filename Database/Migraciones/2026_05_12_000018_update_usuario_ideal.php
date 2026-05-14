    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "UPDATE usuarios SET pass_usu =? WHERE id_usu = 1";
        $pass = "IdealSoporte.2026@";
        $pass = hash("SHA256",$pass);
        
        $this->con->update($sql, [$pass]);
    }

    public function down(){}
};
?>