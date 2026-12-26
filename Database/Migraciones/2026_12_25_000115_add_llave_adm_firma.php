<?php
/**
 * Registra en "Firmas pdf" los documentos de Tesorería que imprimían la firma en
 * blanco o tomaban los firmantes de `firmaspdf_det`. Cada uno lleva una llave
 * (Modules\Tesoreria\DocumentoFirmado), porque el personal crea y renombra
 * documentos en esa pantalla y el id cambia de una entidad a otra.
 *
 * "Traslados bancarios" (11) y "Recibo de caja" (15) ya estaban: se les pone la
 * llave y conservan sus firmantes. Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const TREASURY = 4;

    /** Llave => id que ya tenía el documento. */
    private const EXISTING = [
        'tesoreria.traslado-bancario' => 11,
        'tesoreria.recibo-caja' => 15,
    ];

    /** Llave => nombre en la pantalla. */
    private const DOCUMENTS = [
        'tesoreria.traslado-bancario' => 'Traslados bancarios',
        'tesoreria.recibo-caja' => 'Recibo de caja',
        'tesoreria.consignacion' => 'Consignaciones',
        'tesoreria.devolucion-comision' => 'Devolución de comisión',
        'tesoreria.liquidacion-otros-tributos' => 'Liquidación de otros tributos y su factura',
        'tesoreria.liquidacion-ingresos-internos' => 'Liquidación de ingresos internos',
        'tesoreria.liquidacion-transferencia' => 'Liquidación de recaudo por transferencia',
        'tesoreria.liquidacion-bienes-servicios' => 'Liquidación de bienes y servicios',
        'tesoreria.recaudo-ingresos-internos' => 'Recaudo de ingresos internos',
        'tesoreria.recaudo-transferencia' => 'Recaudo por transferencia',
        'tesoreria.recaudo-transferencia-sgr' => 'Recaudo por transferencia SGR',
        'tesoreria.recaudo-por-clasificar' => 'Recaudo por clasificar',
        'tesoreria.ingreso-identificado' => 'Ingreso identificado',
        'tesoreria.ingreso-bienes-servicios' => 'Ingreso de bienes y servicios',
        'tesoreria.superavit' => 'Superávit',
        'tesoreria.reserva' => 'Reservas',
    ];

    public function up(){
        $this->schema->addColumnIfNotExists('adm_firma', 'llave', 'VARCHAR(80) NULL');

        foreach (self::EXISTING as $key => $id) {
            if (!$this->isRegistered($key)) {
                $this->con->update('UPDATE adm_firma SET llave = ? WHERE id = ? AND modulo_id = ? AND llave IS NULL', [$key, $id, self::TREASURY]);
            }
        }
        foreach (self::DOCUMENTS as $key => $name) {
            if (!$this->isRegistered($key)) {
                $this->con->insert('INSERT INTO adm_firma (nombre, modulo_id, estado, fecha, llave) VALUES (?, ?, ?, ?, ?)', [$name, self::TREASURY, 1, '2026-12-25', $key]);
            }
        }
    }

    /** Los documentos se quedan: pueden tener ya sus firmantes. */
    public function down(){}

    private function isRegistered(string $key): bool
    {
        return !empty($this->con->select('SELECT id FROM adm_firma WHERE llave = ?', [$key]));
    }
};
