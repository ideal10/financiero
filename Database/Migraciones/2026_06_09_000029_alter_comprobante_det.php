    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE comprobante_det CHANGE bodega_ubicacion bodega_ubicacion VARCHAR(100)", []);
    }

    public function down(){}
};
?>