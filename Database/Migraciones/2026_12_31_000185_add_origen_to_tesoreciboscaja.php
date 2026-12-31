<?php
/**
 * El recibo de caja dice qué recaudó (Modules\Tesoreria\ReciboCaja\OrigenRecibo):
 * `origen_tipo` y `origen_id`. A los que ya existen se les pone cuando un registro
 * lo prueba: lo contabilizado para AMS (`ams_registro_contable`) y los abonos de
 * la caja (`tesoabono`). Los demás quedan sin origen y se deduce como siempre.
 *
 * Volver a correrla solo llena los que falten.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        foreach (\Modules\Tesoreria\ReciboCaja\OrigenRecibo::COLUMNS as $column => $type) {
            $this->schema->addColumnIfNotExists('tesoreciboscaja', $column, $type);
        }

        if ($this->schema->tableExists('ams_registro_contable')) {
            // id_recibos is a number, or the list of an agreement payment.
            $names = "JSON_CONTAINS(g.referencia, CAST(CAST(r.id_recibos AS UNSIGNED) AS CHAR), '$.id_recibos')";
            foreach ([
                ['electronic_payment', 'electronic_payment', 'g.documento', $names],
                ['electronic_payment', 'ica_electronic_payment', "SUBSTRING_INDEX(g.documento, ':', 1)", $names],
                ['agreement_payment', 'agreement_payment', 'g.documento', $names],
            ] as [$origin, $type, $id, $isReceipt]) {
                $this->fill($origin, $id, 'ams_registro_contable g', "g.tipo_documento = '{$type}' AND JSON_VALID(g.referencia) AND {$isReceipt}", "r.usuario = 'AMS'");
            }
            $this->fill('ica_slip', 'LEFT(g.documento, 40)', 'ams_registro_contable g', "g.referencia LIKE '{\"tipo_comp\":5,%' AND JSON_VALUE(g.referencia, '$.numerotipo') = CAST(r.id_recibos AS UNSIGNED)", "r.usuario = 'AMS'");
        }

        if ($this->schema->tableExists('tesoabono')) {
            $this->fill('agreement_payment', 'a.id_abono', 'tesoabono a', "a.tipomovimiento = '201' AND a.recibo = r.id_recibos", "r.tipo = '1'");
        }
    }

    private function fill(string $origin, string $id, string $source, string $on, string $where): void
    {
        $this->con->update("UPDATE tesoreciboscaja r JOIN {$source} ON {$on} SET r.origen_tipo = '{$origin}', r.origen_id = {$id} WHERE r.origen_tipo IS NULL AND {$where}", []);
    }

    /** Se quedan: dicen quién deshace los recibos ya guardados. */
    public function down(){}
};
