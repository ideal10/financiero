    <?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE pptorecibocajappto 
        ADD COLUMN IF NOT EXISTS fuente VARCHAR(30) NOT NULL,
        ADD COLUMN IF NOT EXISTS productoservicio VARCHAR(30) NOT NULL,
        ADD COLUMN IF NOT EXISTS seccion_presupuestal VARCHAR(2) NOT NULL,
        ADD COLUMN IF NOT EXISTS medio_pago VARCHAR(3) NOT NULL,
        ADD COLUMN IF NOT EXISTS vigencia_gasto VARCHAR(30) NOT NULL,
        ADD COLUMN IF NOT EXISTS ingreso VARCHAR(20) NOT NULL,
        ADD COLUMN IF NOT EXISTS tipo VARCHAR(10) NOT NULL",[0]);

        $this->con->update("ALTER TABLE pptonotasbanppto
        ADD COLUMN IF NOT EXISTS rp VARCHAR(10) NOT NULL,
        ADD COLUMN IF NOT EXISTS fuente VARCHAR(50) NOT NULL,
        ADD COLUMN IF NOT EXISTS condigo VARCHAR(2) NOT NULL,
        ADD COLUMN IF NOT EXISTS seccion_presupuestal VARCHAR(3) NOT NULL,
        ADD COLUMN IF NOT EXISTS medio_pago VARCHAR(3) NOT NULL,
        ADD COLUMN IF NOT EXISTS vigencia_gasto VARCHAR(2) NOT NULL",[0]);
    }

    public function down(){}
};
?>