<?php
/**
 * Recibo de caja, en `tesoreciboscaja`:
 *
 * - `contribuyente`: el tercero del recibo cuando no es el de su liquidación.
 *   Vacío es el de la liquidación, como en todos los anteriores
 *   (Modules\Tesoreria\ReciboCaja\ContribuyenteRecibo). No se llama `tercero`
 *   para no volver ambiguas las consultas legacy que cruzan las dos tablas;
 * - `descripcion` pasa de 100 a 500 caracteres, los del concepto del comprobante:
 *   un concepto más largo quedaba cortado en el recibo.
 *
 * Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const TABLE = 'tesoreciboscaja';

    private const CONCEPT_LENGTH = 500;

    public function up(){
        $this->schema->addColumnIfNotExists(self::TABLE, 'contribuyente', "VARCHAR(40) NOT NULL DEFAULT ''");

        $column = $this->con->select(
            'SELECT CHARACTER_MAXIMUM_LENGTH AS largo FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [self::TABLE, 'descripcion']
        );
        if (!empty($column) && (int) $column['largo'] < self::CONCEPT_LENGTH) {
            $this->con->update('ALTER TABLE '.self::TABLE.' MODIFY descripcion VARCHAR('.self::CONCEPT_LENGTH.') NOT NULL', []);
        }
    }

    /** No se devuelve: el contribuyente es dato de los recibos y acortar el concepto lo cortaría. */
    public function down(){}
};
