<?php
/**
 * Registra en "Firmas pdf" el certificado de retención, con su llave
 * (Modules\Tesoreria\DocumentoFirmado). Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const TREASURY = 4;

    /** llave => nombre */
    private const DOCUMENTS = [
        'tesoreria.certificado-retencion' => 'Certificado de retención',
    ];

    public function up(){
        foreach (self::DOCUMENTS as $key => $name) {
            if (empty($this->con->select('SELECT id FROM adm_firma WHERE llave = ?', [$key]))) {
                $this->con->insert('INSERT INTO adm_firma (nombre, modulo_id, estado, fecha, llave) VALUES (?, ?, ?, ?, ?)', [$name, self::TREASURY, 1, '2026-12-27', $key]);
            }
        }
    }

    /** Los documentos se quedan: pueden tener ya sus firmantes. */
    public function down(){}
};
