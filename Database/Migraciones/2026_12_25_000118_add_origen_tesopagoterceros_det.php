<?php
/**
 * Pago de recaudo a terceros:
 *
 * - su detalle gana `origen`, la clase del documento que se paga
 *   (Modules\Tesoreria\PagoTerceros\OrigenPago), que con `consecutivo` evita pagarlo
 *   dos veces. Los pagos anteriores quedan sin origen;
 * - "Pago recaudo a terceros" (22), que ya estaba en "Firmas pdf", recibe su llave
 *   (Modules\Tesoreria\DocumentoFirmado) y conserva sus firmantes; si no está, se
 *   crea.
 *
 * Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const TABLE = 'tesopagoterceros_det';

    private const TREASURY = 4;

    private const KEY = 'tesoreria.pago-terceros';

    private const EXISTING = 22;

    public function up(){
        $this->schema->addColumnIfNotExists(self::TABLE, 'origen', "VARCHAR(20) NOT NULL DEFAULT ''");
        if (!$this->schema->indexExists(self::TABLE, 'idx_id_pago')) {
            $this->con->update('ALTER TABLE '.self::TABLE.' ADD INDEX idx_id_pago (id_pago), ADD INDEX idx_concepto (tipo, movimiento)', []);
        }

        if (!$this->isRegistered()) {
            $this->con->update("UPDATE adm_firma SET llave = ? WHERE id = ? AND modulo_id = ? AND llave IS NULL AND nombre LIKE '%recaudo%tercero%'", [self::KEY, self::EXISTING, self::TREASURY]);
        }
        if (!$this->isRegistered()) {
            $this->con->insert('INSERT INTO adm_firma (nombre, modulo_id, estado, fecha, llave) VALUES (?, ?, ?, ?, ?)', ['Pago recaudo a terceros', self::TREASURY, 1, '2026-12-25', self::KEY]);
        }
    }

    /** No se devuelve: el origen es dato de los pagos y el documento puede tener ya sus firmantes. */
    public function down(){}

    private function isRegistered(): bool
    {
        return !empty($this->con->select('SELECT id FROM adm_firma WHERE llave = ?', [self::KEY]));
    }
};
