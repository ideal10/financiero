<?php
/**
 * Lo que paga cada egreso no presupuestal gana su propio id y su centro de costo.
 *
 * La llave era (egreso, concepto, tipo): si un egreso llevaba dos veces el mismo
 * concepto, el segundo no se guardaba y nadie se enteraba, aunque sí quedaba en el
 * comprobante. Las columnas van al final porque el reflejar viejo lee la tabla por
 * posición. Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const TABLE = 'tesopagotercerosvigant_det';

    public function up(){
        $this->schema->addColumnIfNotExists(self::TABLE, 'cc', "VARCHAR(4) NOT NULL DEFAULT ''");
        if (!$this->schema->columnExists(self::TABLE, 'id')) {
            $primary = $this->schema->indexExists(self::TABLE, 'PRIMARY') ? 'DROP PRIMARY KEY, ' : '';
            $this->con->update('ALTER TABLE '.self::TABLE." {$primary}ADD COLUMN id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, ADD INDEX idx_id_pago (id_pago)", []);
        }
        $this->con->update('UPDATE '.self::TABLE." d INNER JOIN tesopagotercerosvigant e ON e.id_pago = d.id_pago SET d.cc = e.cc WHERE d.cc = ''", []);
    }

    /** No se devuelve: con conceptos repetidos la llave anterior ya no cabe. */
    public function down(){}
};
