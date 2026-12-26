<?php
/**
 * Registra en "Firmas pdf" las tres reversiones de liquidación, con su llave
 * (Modules\Tesoreria\DocumentoFirmado). Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const TREASURY = 4;

    /** llave => nombre */
    private const DOCUMENTS = [
        'tesoreria.reversion-ingresos-internos' => 'Reversión de liquidación de ingresos internos',
        'tesoreria.reversion-otros-tributos' => 'Reversión de liquidación de otros tributos',
        'tesoreria.reversion-transferencia' => 'Reversión de liquidación de recaudo por transferencia',
    ];

    public function up(){
        foreach (self::DOCUMENTS as $key => $name) {
            if (empty($this->con->select('SELECT id FROM adm_firma WHERE llave = ?', [$key]))) {
                $this->con->insert('INSERT INTO adm_firma (nombre, modulo_id, estado, fecha, llave) VALUES (?, ?, ?, ?, ?)', [$name, self::TREASURY, 1, '2026-12-25', $key]);
            }
        }
    }

    /** Los documentos se quedan: pueden tener ya sus firmantes. */
    public function down(){}
};
