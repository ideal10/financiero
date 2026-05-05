    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE ccpproyectospresupuesto_presupuesto  
       change detalle_sectorial detalle_sectorial varchar(25) not null",[]);
    }

    public function down(){
        
    }
};
?>