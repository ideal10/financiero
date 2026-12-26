<?php
/**
 * Registra "Egreso no presupuestal" en "Firmas pdf", con su llave
 * (Modules\Tesoreria\DocumentoFirmado). Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const TREASURY = 4;

    private const KEY = 'tesoreria.egreso-no-presupuestal';

    public function up(){
        if (empty($this->con->select('SELECT id FROM adm_firma WHERE llave = ?', [self::KEY]))) {
            $this->con->insert('INSERT INTO adm_firma (nombre, modulo_id, estado, fecha, llave) VALUES (?, ?, ?, ?, ?)', ['Egreso no presupuestal', self::TREASURY, 1, '2026-12-25', self::KEY]);
        }
    }

    /** El documento se queda: puede tener ya sus firmantes. */
    public function down(){}
};
