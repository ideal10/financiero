<?php
/**
 * El historial de cambios de banco de todos los documentos (Tesorería >
 * Herramientas > Cambio de Banco), en una sola tabla. Antes cada tipo tenía la
 * suya, con columnas distintas, y otros seis tipos no tenían ninguna.
 *
 * `orden` es el número del cambio en su documento: la llave única impide que
 * dos personas a la vez pasen del tope. Copia lo que había en las cinco tablas
 * anteriores, que se conservan sin usar. Volver a correrla no cambia nada.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    /** tipo => tabla anterior */
    private const EGRESOS = [
        'egresos' => 'tesoegresos_banco',
        'egresos-nomina' => 'tesoegresosnomina_banco',
    ];

    /** tipo => [tabla anterior, número del documento, fecha, forma en que se recaudó] */
    private const RECAUDOS = [
        'recibos-caja' => ['tesoreciboscaja_banco', 'id_recibos', 'fecha_mod', "IF(b.recaudo_ant = 'caja', 'caja', '')"],
        'ingresos-internos' => ['tesosinreciboscaja_banco', 'id_recibos', 'fecha_mod', "''"],
        'recaudos-transferencia' => ['tesorecaudotransferencia_banco', 'id_recaudo', 'fecha', "''"],
    ];

    public function up(){
        $this->con->update(
            "CREATE TABLE IF NOT EXISTS tesocambios_banco (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                tipo VARCHAR(30) NOT NULL COMMENT 'Modules\\\\Tesoreria\\\\CambioBanco\\\\TipoDocumento',
                numero INT NOT NULL COMMENT 'Número del documento',
                orden TINYINT UNSIGNED NOT NULL COMMENT 'Primer cambio del documento, segundo…',
                fecha DATETIME NULL,
                usuario VARCHAR(50) NOT NULL DEFAULT '' COMMENT 'Documento de quien lo hizo; en los egresos anteriores, su usuario',
                causa VARCHAR(400) NOT NULL DEFAULT '',
                cuenta_ant VARCHAR(40) NOT NULL DEFAULT '' COMMENT 'Cuenta contable',
                cuenta_nueva VARCHAR(40) NOT NULL DEFAULT '',
                numero_ant VARCHAR(50) NOT NULL DEFAULT '' COMMENT 'Número de la cuenta en el banco',
                numero_nuevo VARCHAR(50) NOT NULL DEFAULT '',
                forma_ant VARCHAR(20) NOT NULL DEFAULT '' COMMENT 'cheque, transferencia o caja',
                forma_nueva VARCHAR(20) NOT NULL DEFAULT '',
                referencia_ant VARCHAR(40) NOT NULL DEFAULT '' COMMENT 'Cheque o transferencia',
                referencia_nueva VARCHAR(40) NOT NULL DEFAULT '',
                UNIQUE KEY uk_cambio_banco (tipo, numero, orden),
                KEY idx_cambio_banco_fecha (fecha)
            ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci",
            []
        );

        foreach (self::EGRESOS as $tipo => $tabla) {
            $this->copiar($tipo, $tabla, 'id_egreso', 'fecha_mod', 'objeto', [
                'cuenta_ant' => 'b.banco_ant', 'cuenta_nueva' => 'b.banco_nu', 'numero_ant' => 'b.cuentabanco_ant', 'numero_nuevo' => 'b.cuentanbanco_nu',
                'forma_ant' => "IF(b.tipo_ant = '0', '', b.tipo_ant)", 'forma_nueva' => "IF(b.tipo_nu = '0', '', b.tipo_nu)",
                'referencia_ant' => 'b.cheque_ant', 'referencia_nueva' => 'b.cheque_nu',
            ]);
        }
        foreach (self::RECAUDOS as $tipo => [$tabla, $numero, $fecha, $forma]) {
            $cuenta = "(SELECT c.cuenta FROM tesobancosctas c WHERE c.ncuentaban = b.%s ORDER BY c.estado = 'S' DESC, c.cuenta LIMIT 1)";
            $this->copiar($tipo, $tabla, $numero, $fecha, 'concepto', [
                'cuenta_ant' => sprintf($cuenta, 'cuentabanco_ant'), 'cuenta_nueva' => sprintf($cuenta, 'cuentabanco_nu'),
                'numero_ant' => 'b.cuentabanco_ant', 'numero_nuevo' => 'b.cuentabanco_nu', 'forma_ant' => $forma,
            ]);
        }
    }

    /**
     * @param array<string, string> $columnas columna nueva => expresión sobre la fila anterior (b)
     */
    private function copiar(string $tipo, string $tabla, string $numero, string $fecha, string $causa, array $columnas){
        if (! $this->schema->tableExists($tabla)) {
            return;
        }
        $valores = implode(', ', array_map(static fn (string $valor): string => "COALESCE({$valor}, '')", $columnas));
        $this->con->update(
            'INSERT INTO tesocambios_banco (tipo, numero, orden, fecha, usuario, causa, '.implode(', ', array_keys($columnas)).")
             SELECT ?, b.{$numero}, ROW_NUMBER() OVER (PARTITION BY b.{$numero} ORDER BY b.id),
                    IF(b.{$fecha} REGEXP '^[12][0-9]{3}-[0-9]{2}-[0-9]{2}', CAST(LEFT(b.{$fecha}, 19) AS DATETIME), NULL),
                    COALESCE(b.usuario, ''), LEFT(COALESCE(b.{$causa}, ''), 400), {$valores}
               FROM {$tabla} b
              WHERE NOT EXISTS (SELECT 1 FROM tesocambios_banco y WHERE y.tipo = ?)",
            [$tipo, $tipo]
        );
    }

    /** No se borra: es la constancia de los cambios. */
    public function down(){}
};
