    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE tesoegresosnomina_det ADD COLUMN IF NOT EXISTS bpin varchar(50) NOT NULL", []);
        $this->con->update("ALTER TABLE tesoegresosnomina_det ADD COLUMN IF NOT EXISTS indicador_producto varchar(50) NOT NULL", []);
        $this->con->update("ALTER TABLE tesoegresosnomina_det ADD COLUMN IF NOT EXISTS productoservicio varchar(50) NOT NULL", []);
        $this->con->update("ALTER TABLE tesoegresosnomina_det ADD COLUMN IF NOT EXISTS medio_pago enum('CSF','SSF') NOT NULL", []);
        $this->con->update("ALTER TABLE tesoegresosnomina_det ADD COLUMN IF NOT EXISTS codigo_politicap varchar(50) NOT NULL", []);
        $this->con->update("ALTER TABLE tesoegresosnomina_det ADD COLUMN IF NOT EXISTS tipo_mov varchar(3) NOT NULL", []);
        $this->con->update("ALTER TABLE tesoegresosnomina_det ADD COLUMN IF NOT EXISTS cod_fun varchar(10) NOT NULL", []);
        $this->con->update("ALTER TABLE tesoegresosnomina_det ADD COLUMN IF NOT EXISTS seccion_presupuestal varchar(10) NOT NULL", []);
        $this->con->update("ALTER TABLE tesoegresosnomina_det ADD COLUMN IF NOT EXISTS vigencia_gasto varchar(10) NOT NULL", []);
    }

    public function down(){}
};
?>