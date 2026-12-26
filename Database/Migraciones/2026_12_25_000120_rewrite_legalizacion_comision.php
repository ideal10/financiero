<?php
/**
 * Legalización de comisión:
 *
 * - los valores eran FLOAT, que solo guarda unas siete cifras (1.234.567,89 se leía
 *   como 1.234.570). Pasan a DOUBLE, redondeados a centavos;
 * - el tercero de cada gasto era un INT: un documento mayor que 2.147.483.647, o con
 *   letras, quedaba cambiado por otro. Pasa a texto, como `terceros.cedulanit`. El
 *   concepto y la cuenta toman el tamaño de sus tablas;
 * - índices por legalización y por obligación;
 * - registra el documento en "Firmas pdf", con su llave
 *   (Modules\Tesoreria\DocumentoFirmado).
 *
 * Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const TREASURY = 4;

    private const KEY = 'tesoreria.legalizacion-comision';

    public function up(){
        $this->con->update('ALTER TABLE teso_legalizacion MODIFY valor_obligacion DOUBLE NOT NULL, MODIFY valor_legalizacion DOUBLE NOT NULL', []);
        $this->con->update('UPDATE teso_legalizacion SET valor_obligacion = ROUND(valor_obligacion, 2), valor_legalizacion = ROUND(valor_legalizacion, 2)', []);
        $this->con->update("ALTER TABLE teso_legalizacion_det MODIFY tercero VARCHAR(50) NOT NULL, MODIFY concepto VARCHAR(5) NOT NULL, MODIFY cuenta_contable VARCHAR(20) NOT NULL, MODIFY valor DOUBLE NOT NULL", []);
        $this->con->update('UPDATE teso_legalizacion_det SET valor = ROUND(valor, 2)', []);
        if (!$this->schema->indexExists('teso_legalizacion', 'idx_cod_obligacion')) {
            $this->con->update('ALTER TABLE teso_legalizacion ADD INDEX idx_cod_obligacion (cod_obligacion)', []);
        }
        if (!$this->schema->indexExists('teso_legalizacion_det', 'idx_consec_legalizacion')) {
            $this->con->update('ALTER TABLE teso_legalizacion_det ADD INDEX idx_consec_legalizacion (consec_legalizacion)', []);
        }

        if (empty($this->con->select('SELECT id FROM adm_firma WHERE llave = ?', [self::KEY]))) {
            $this->con->insert('INSERT INTO adm_firma (nombre, modulo_id, estado, fecha, llave) VALUES (?, ?, ?, ?, ?)', ['Legalización de comisión', self::TREASURY, 1, '2026-12-25', self::KEY]);
        }
    }

    /** No se devuelve: los tipos viejos dañaban los datos y el documento puede tener ya sus firmantes. */
    public function down(){}
};
