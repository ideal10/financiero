<?php
/**
 * Da su llave en "Firmas pdf" al certificado de contratos por tercero
 * (Modules\Contratacion\DocumentoFirmado), que se buscaba por el nombre y se creaba al
 * iniciar sesión. Conserva sus firmantes. Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const PRESUPUESTO = 11;

    private const LLAVE = 'contratacion.certificado-contratos-tercero';

    private const NOMBRE = 'Certificados de contratos por tercero';

    public function up(){
        if (!empty($this->con->select('SELECT id FROM adm_firma WHERE llave = ?', [self::LLAVE]))) {
            return;
        }
        $firma = $this->con->select('SELECT id FROM adm_firma WHERE nombre = ? AND modulo_id = ? AND llave IS NULL ORDER BY id LIMIT 1', [self::NOMBRE, self::PRESUPUESTO]);
        if (empty($firma)) {
            $this->con->insert('INSERT INTO adm_firma (nombre, modulo_id, estado, fecha, llave) VALUES (?, ?, ?, ?, ?)', [self::NOMBRE, self::PRESUPUESTO, 1, '2026-12-30', self::LLAVE]);
        } else {
            $this->con->update('UPDATE adm_firma SET llave = ? WHERE id = ?', [self::LLAVE, $firma['id']]);
        }
    }

    /** El documento se queda: puede tener ya sus firmantes. */
    public function down(){}
};
