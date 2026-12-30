<?php
/**
 * El inventario de almacén, llevado como inventario permanente (Resolución 533
 * de 2015 de la CGN, Normas, 9.2.4). Son tablas nuevas: las de antes
 * (almginventario, alm_registro_no_contable…) no cambian.
 *
 * De inventario_documentos hacia abajo solo escribe
 * Modules\Almacen\Inventario\InventarioRecorder, y nada se edita ni se borra:
 * un documento se deshace con otro que lo reversa.
 *
 * @var Mysql $con
 */
return new class($con) extends Migration {
    private const TABLAS = [
        'inventario_bodegas' => "
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            codigo VARCHAR(10) NOT NULL,
            nombre VARCHAR(100) NOT NULL,
            activo TINYINT(1) NOT NULL DEFAULT 1,
            UNIQUE KEY uk_inventario_bodega (codigo)",
        'inventario_grupos' => "
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            codigo VARCHAR(4) NOT NULL,
            nombre VARCHAR(100) NOT NULL,
            metodo ENUM('promedio','peps','especifica') NOT NULL COMMENT 'Fijo desde el primer movimiento de un artículo del grupo',
            concepto VARCHAR(5) NOT NULL DEFAULT '' COMMENT 'conceptoscontables, módulo 5, tipo AE',
            activo TINYINT(1) NOT NULL DEFAULT 1,
            UNIQUE KEY uk_inventario_grupo (codigo)",
        'inventario_articulos' => "
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            grupo_id INT NOT NULL,
            codigo VARCHAR(9) NOT NULL COMMENT 'Código del grupo y consecutivo de cinco cifras',
            nombre VARCHAR(300) NOT NULL,
            unspsc VARCHAR(10) NOT NULL DEFAULT '',
            unidad VARCHAR(50) NOT NULL,
            clase ENUM('consumo','devolutivo') NOT NULL,
            activo TINYINT(1) NOT NULL DEFAULT 1,
            UNIQUE KEY uk_inventario_articulo (codigo),
            CONSTRAINT fk_inventario_articulo_grupo FOREIGN KEY (grupo_id) REFERENCES inventario_grupos (id)",
        'inventario_documentos' => "
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            tipo VARCHAR(30) NOT NULL COMMENT 'Modules\\\\Almacen\\\\Inventario\\\\TipoMovimiento',
            numero INT NOT NULL,
            control ENUM('contable','administrativo') NOT NULL COMMENT 'El administrativo no hace comprobante',
            fecha DATE NOT NULL,
            bodega_id INT NOT NULL,
            bodega_destino_id INT NULL COMMENT 'A dónde va un traslado',
            tercero VARCHAR(50) NOT NULL DEFAULT '',
            dependencia INT NULL COMMENT 'planacareas.codarea',
            soporte VARCHAR(100) NOT NULL DEFAULT '' COMMENT 'Contrato, factura o acta',
            descripcion VARCHAR(400) NOT NULL,
            reversa_id INT NULL COMMENT 'El documento que deshace',
            comprobante_tipo INT NULL,
            comprobante_numero INT NULL,
            usuario_id INT NOT NULL,
            creado_en DATETIME NOT NULL,
            UNIQUE KEY uk_inventario_documento (tipo, numero),
            UNIQUE KEY uk_inventario_reversa (reversa_id),
            KEY idx_inventario_documento_fecha (fecha),
            CONSTRAINT fk_inventario_documento_bodega FOREIGN KEY (bodega_id) REFERENCES inventario_bodegas (id),
            CONSTRAINT fk_inventario_documento_destino FOREIGN KEY (bodega_destino_id) REFERENCES inventario_bodegas (id),
            CONSTRAINT fk_inventario_documento_reversa FOREIGN KEY (reversa_id) REFERENCES inventario_documentos (id)",
        'inventario_lineas' => "
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            documento_id INT NOT NULL,
            orden SMALLINT UNSIGNED NOT NULL,
            articulo_id INT NOT NULL,
            cantidad DECIMAL(18,4) NOT NULL,
            costo DECIMAL(18,2) NOT NULL COMMENT 'Lo dice la entrada; en la salida se calcula',
            referencia VARCHAR(100) NOT NULL DEFAULT '' COMMENT 'Serie o lote',
            centro_costo VARCHAR(2) NOT NULL DEFAULT '',
            cuenta VARCHAR(20) NOT NULL DEFAULT '' COMMENT 'Contrapartida de la cuenta del inventario',
            UNIQUE KEY uk_inventario_linea (documento_id, orden),
            CONSTRAINT fk_inventario_linea_documento FOREIGN KEY (documento_id) REFERENCES inventario_documentos (id),
            CONSTRAINT fk_inventario_linea_articulo FOREIGN KEY (articulo_id) REFERENCES inventario_articulos (id)",
        'inventario_existencias' => "
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            articulo_id INT NOT NULL,
            bodega_id INT NOT NULL,
            control ENUM('contable','administrativo') NOT NULL,
            cantidad DECIMAL(18,4) NOT NULL DEFAULT 0,
            costo DECIMAL(18,2) NOT NULL DEFAULT 0,
            ultimo_movimiento DATE NULL,
            UNIQUE KEY uk_inventario_existencia (articulo_id, bodega_id, control),
            CONSTRAINT fk_inventario_existencia_articulo FOREIGN KEY (articulo_id) REFERENCES inventario_articulos (id),
            CONSTRAINT fk_inventario_existencia_bodega FOREIGN KEY (bodega_id) REFERENCES inventario_bodegas (id)",
        'inventario_movimientos' => "
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY COMMENT 'El orden del Kardex',
            existencia_id INT NOT NULL,
            linea_id INT NOT NULL,
            fecha DATE NOT NULL,
            cantidad DECIMAL(18,4) NOT NULL COMMENT 'Negativa cuando sale',
            costo DECIMAL(18,2) NOT NULL COMMENT 'Negativo cuando sale',
            saldo_cantidad DECIMAL(18,4) NOT NULL,
            saldo_costo DECIMAL(18,2) NOT NULL,
            KEY idx_inventario_movimiento (existencia_id, fecha, id),
            CONSTRAINT fk_inventario_movimiento_existencia FOREIGN KEY (existencia_id) REFERENCES inventario_existencias (id),
            CONSTRAINT fk_inventario_movimiento_linea FOREIGN KEY (linea_id) REFERENCES inventario_lineas (id)",
        'inventario_capas' => "
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY COMMENT 'El orden en que entraron',
            existencia_id INT NOT NULL,
            movimiento_id INT NOT NULL COMMENT 'La entrada de la que viene',
            referencia VARCHAR(100) NOT NULL DEFAULT '',
            cantidad DECIMAL(18,4) NOT NULL COMMENT 'Lo que queda',
            costo DECIMAL(18,2) NOT NULL COMMENT 'Lo que queda',
            UNIQUE KEY uk_inventario_capa (movimiento_id),
            KEY idx_inventario_capa (existencia_id, cantidad),
            CONSTRAINT fk_inventario_capa_existencia FOREIGN KEY (existencia_id) REFERENCES inventario_existencias (id),
            CONSTRAINT fk_inventario_capa_movimiento FOREIGN KEY (movimiento_id) REFERENCES inventario_movimientos (id)",
        'inventario_capa_usos' => "
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            capa_id INT NOT NULL,
            movimiento_id INT NOT NULL COMMENT 'La salida que la tomó',
            cantidad DECIMAL(18,4) NOT NULL,
            costo DECIMAL(18,2) NOT NULL,
            UNIQUE KEY uk_inventario_capa_uso (capa_id, movimiento_id),
            CONSTRAINT fk_inventario_uso_capa FOREIGN KEY (capa_id) REFERENCES inventario_capas (id),
            CONSTRAINT fk_inventario_uso_movimiento FOREIGN KEY (movimiento_id) REFERENCES inventario_movimientos (id)",
    ];

    public function up(){
        foreach (self::TABLAS as $tabla => $columnas) {
            $this->con->update("CREATE TABLE IF NOT EXISTS {$tabla} ({$columnas}) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci", []);
        }
    }

    /** No se borran: son el Kardex de la entidad. */
    public function down(){}
};
