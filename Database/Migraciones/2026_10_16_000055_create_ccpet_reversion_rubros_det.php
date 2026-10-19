<?php
/** @var Mysql $con */
return new class($con) extends Migration {
    public function up(){
        $sql = "CREATE TABLE IF NOT EXISTS ccpet_reversion_rubros_det (
        id_rubro_det INT NOT NULL AUTO_INCREMENT,
        id_rubro INT NOT NULL,
        fecha DATE NOT NULL,
        codigo VARCHAR(100) NOT NULL,
        fuente VARCHAR(100) NOT NULL,
        dependencia VARCHAR(3) NOT NULL,
        vigencia_codigo tinyint  NOT NULL,
        vigencia VARCHAR(4) NOT  NULL,
        medio_pago VARCHAR(3) NOT NULL,
        valor DOUBLE NOT NULL,
        estado VARCHAR(1) NOT NULL,
        PRIMARY KEY (id_rubro_det),
        INDEX idx_id_rubro (id_rubro),  
        CONSTRAINT fk_reversion_rubros_det
        FOREIGN KEY (id_rubro)
        REFERENCES ccpet_reversion_rubros (id_rubro)    
        )";

        $this->con->update($sql,[]);
    }

    public function down(){
        $this->con->update("DROP TABLE IF EXISTS ccpet_reversion_rubros_det",[]);
    }
};
?>