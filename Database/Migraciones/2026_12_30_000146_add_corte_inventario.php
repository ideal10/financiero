<?php
/**
 * El corte del inventario: el día en que una entidad dejó las tablas de antes
 * (almginventario…) y empezó con inventario_*. Lo escribe
 * `php artisan inventario:migrar`; sin fila, la entidad sigue con las de antes.
 *
 * Y el RP de una entrada por compra, con el que Contabilidad la relaciona con
 * su pago.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    public function up(){
        $this->con->update("CREATE TABLE IF NOT EXISTS inventario_corte (
            id TINYINT NOT NULL DEFAULT 1 PRIMARY KEY COMMENT 'Una sola fila',
            fecha DATE NOT NULL,
            usuario_id INT NOT NULL,
            creado_en DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci", []);
        foreach (['rp' => "INT NULL COMMENT 'ccpetrp.consvigencia' AFTER soporte", 'rp_vigencia' => 'SMALLINT NULL AFTER rp'] as $columna => $tipo) {
            if (!$this->con->select("SHOW COLUMNS FROM inventario_documentos LIKE '{$columna}'")) {
                $this->con->update("ALTER TABLE inventario_documentos ADD COLUMN {$columna} {$tipo}", []);
            }
        }
        if (!$this->con->select("SHOW INDEX FROM inventario_documentos WHERE Key_name = 'idx_inventario_documento_rp'")) {
            $this->con->update('ALTER TABLE inventario_documentos ADD KEY idx_inventario_documento_rp (rp, rp_vigencia)', []);
        }
    }

    public function down(){}
};
