<?php
/**
 * Algunas entidades tienen `tesobienesservicios_det` sin el IVA de cada
 * ingreso ni su concepto, y ahí no se podía guardar ninguna liquidación de
 * bienes y servicios. Las que ya las tienen quedan igual.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("ALTER TABLE tesobienesservicios_det
            ADD COLUMN IF NOT EXISTS iva DOUBLE NOT NULL DEFAULT 0,
            ADD COLUMN IF NOT EXISTS cod_iva VARCHAR(5) NOT NULL DEFAULT ''", []);
    }

    // No se quitan: hay entidades que las tenían antes de esta migración.
    public function down(){}
};
