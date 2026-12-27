<?php
/**
 * Lo que cada egreso paga de cada rubro de su obligación y lo que le retiene,
 * para poder pagarla por partes.
 *
 * Los egresos anteriores no tienen filas: pagaron la obligación completa y así
 * los leen los reportes (Modules\Tesoreria\Egreso\PagosSql). El estado no se
 * repite aquí: es el de `tesoegresos`.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update(
            "CREATE TABLE IF NOT EXISTS tesoegresos_det (
                id_egreso INT NOT NULL,
                id_orden_det INT NOT NULL COMMENT 'tesoordenpago_det.id_det',
                id_orden INT NOT NULL,
                valor_bruto DECIMAL(20,2) NOT NULL DEFAULT 0,
                valor_retencion DECIMAL(20,2) NOT NULL DEFAULT 0,
                valor_neto DECIMAL(20,2) NOT NULL DEFAULT 0,
                PRIMARY KEY (id_egreso, id_orden_det),
                KEY tesoegresos_det_id_orden_index (id_orden)
            ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci",
            []
        );
        $this->con->update(
            "CREATE TABLE IF NOT EXISTS tesoegresos_retenciones (
                id_egreso INT NOT NULL,
                id_orden_det INT NOT NULL COMMENT 'tesoordenpago_det.id_det',
                id_retencion VARCHAR(4) NOT NULL,
                valor DECIMAL(20,2) NOT NULL DEFAULT 0,
                PRIMARY KEY (id_egreso, id_orden_det, id_retencion)
            ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci",
            []
        );
        // El saldo de una obligación se calcula con sus egresos: sin índice los recorre todos.
        $this->schema->addIndexIfNotExists('tesoegresos', 'tesoegresos_id_orden_index', ['id_orden']);
    }

    /** No se borran: dirían que cada pago parcial pagó la obligación completa. */
    public function down(){}
};
