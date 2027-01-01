<?php

/**
 * Las tablas del kardex de prueba de Almacén > Movimientos > Kardex (docs/es/almacen/kardex.md).
 * Son solo suyas: no leen ni cambian las de las entradas y salidas de siempre.
 * Un movimiento guarda cantidad y valor con signo: más, entra; menos, sale.
 */
return new class($con) extends Migration {
    private const TABLAS = [
        'kardex_parametros' => "
            id TINYINT UNSIGNED NOT NULL PRIMARY KEY COMMENT 'Siempre 1',
            entidad VARCHAR(8) NOT NULL DEFAULT 'publica' COMMENT 'publica, privada o mixta',
            metodos VARCHAR(40) NOT NULL DEFAULT 'promedio,peps' COMMENT 'Los que puede escoger una bodega',
            moneda CHAR(3) NOT NULL DEFAULT 'COP',
            decimales TINYINT UNSIGNED NOT NULL DEFAULT 2,
            impuesto VARCHAR(8) NOT NULL DEFAULT 'linea' COMMENT 'sumar, no_sumar o linea',
            separa_flujos TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1: contable y no contable por aparte',
            stock_negativo VARCHAR(8) NOT NULL DEFAULT 'bloquear' COMMENT 'bloquear o advertir',
            soporte_duplicado VARCHAR(8) NOT NULL DEFAULT 'bloquear' COMMENT 'bloquear o advertir',
            entrada_usada VARCHAR(9) NOT NULL DEFAULT 'bloquear' COMMENT 'Revertir una entrada con salidas posteriores, en promedio: bloquear o autorizar',
            metodos_distintos VARCHAR(8) NOT NULL DEFAULT 'bloquear' COMMENT 'Un artículo contable en bodegas de distinto método: bloquear o permitir',
            cerrado_hasta DATE NULL COMMENT 'Cierre propio del kardex, además del de Contabilidad'",
        'kardex_unidades' => "
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(50) NOT NULL,
            sigla VARCHAR(10) NOT NULL,
            decimales TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1: admite 1,5',
            activo TINYINT(1) NOT NULL DEFAULT 1,
            UNIQUE KEY uk_kardex_unidades_nombre (nombre)",
        'kardex_categorias' => "
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            nombre VARCHAR(100) NOT NULL,
            activo TINYINT(1) NOT NULL DEFAULT 1,
            UNIQUE KEY uk_kardex_categorias_nombre (nombre)",
        'kardex_bodegas' => "
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            codigo VARCHAR(10) NOT NULL,
            nombre VARCHAR(100) NOT NULL,
            metodo VARCHAR(8) NOT NULL COMMENT 'promedio, peps o ueps; fijo desde el primer movimiento',
            activo TINYINT(1) NOT NULL DEFAULT 1,
            UNIQUE KEY uk_kardex_bodegas_codigo (codigo),
            UNIQUE KEY uk_kardex_bodegas_nombre (nombre),
            CONSTRAINT ck_kardex_bodegas_metodo CHECK (metodo IN ('promedio', 'peps', 'ueps'))",
        'kardex_articulos' => "
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            codigo VARCHAR(20) NOT NULL,
            nombre VARCHAR(255) NOT NULL,
            categoria_id INT UNSIGNED NOT NULL,
            unidad_id INT UNSIGNED NOT NULL,
            servicio TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1: no entra al kardex',
            activo TINYINT(1) NOT NULL DEFAULT 1,
            UNIQUE KEY uk_kardex_articulos_codigo (codigo),
            UNIQUE KEY uk_kardex_articulos_nombre (nombre),
            CONSTRAINT fk_kardex_articulos_categoria FOREIGN KEY (categoria_id) REFERENCES kardex_categorias (id),
            CONSTRAINT fk_kardex_articulos_unidad FOREIGN KEY (unidad_id) REFERENCES kardex_unidades (id)",
        'kardex_tipos' => "
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            codigo VARCHAR(5) NOT NULL,
            nombre VARCHAR(60) NOT NULL,
            naturaleza VARCHAR(10) NOT NULL COMMENT 'entrada, salida, traslado o correccion (del sistema)',
            costo VARCHAR(9) NOT NULL COMMENT 'digitado, calculado u origen (el del documento que cita)',
            pide_tercero TINYINT(1) NOT NULL DEFAULT 0,
            pide_soporte TINYINT(1) NOT NULL DEFAULT 0,
            inicial TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1: solo como primer movimiento del artículo en la bodega',
            activo TINYINT(1) NOT NULL DEFAULT 1,
            UNIQUE KEY uk_kardex_tipos_codigo (codigo),
            UNIQUE KEY uk_kardex_tipos_nombre (nombre)",
        'kardex_documentos' => "
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            tipo_id INT UNSIGNED NOT NULL,
            numero INT UNSIGNED NOT NULL COMMENT 'Por tipo',
            fecha DATE NOT NULL,
            flujo VARCHAR(11) NOT NULL DEFAULT 'contable' COMMENT 'contable o no_contable',
            tercero_documento VARCHAR(50) NOT NULL DEFAULT '',
            tercero_nombre VARCHAR(255) NOT NULL DEFAULT '',
            soporte_numero VARCHAR(50) NOT NULL DEFAULT '',
            soporte_fecha DATE NULL,
            observacion VARCHAR(1000) NOT NULL DEFAULT '',
            origen_id INT UNSIGNED NULL COMMENT 'El que cita una devolución',
            corrige_id INT UNSIGNED NULL COMMENT 'El que revierte o anula',
            accion VARCHAR(9) NOT NULL DEFAULT 'normal' COMMENT 'normal, reversion o anulacion',
            estado VARCHAR(10) NOT NULL COMMENT 'borrador, confirmado o anulado',
            motivo VARCHAR(500) NOT NULL DEFAULT '' COMMENT 'De la reversión, la anulación o el descarte',
            autorizado TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1: reversión con salidas posteriores, autorizada',
            usuario_id INT NOT NULL,
            usuario_nombre VARCHAR(200) NOT NULL,
            creado_en DATETIME NOT NULL,
            confirmado_en DATETIME NULL,
            llave CHAR(32) NOT NULL COMMENT 'La del formulario: enviarlo dos veces guarda uno',
            UNIQUE KEY uk_kardex_documentos_numero (tipo_id, numero),
            UNIQUE KEY uk_kardex_documentos_llave (llave),
            KEY idx_kardex_documentos_fecha (fecha),
            CONSTRAINT fk_kardex_documentos_tipo FOREIGN KEY (tipo_id) REFERENCES kardex_tipos (id),
            CONSTRAINT fk_kardex_documentos_origen FOREIGN KEY (origen_id) REFERENCES kardex_documentos (id),
            CONSTRAINT fk_kardex_documentos_corrige FOREIGN KEY (corrige_id) REFERENCES kardex_documentos (id)",
        'kardex_lineas' => "
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            documento_id INT UNSIGNED NOT NULL,
            articulo_id INT UNSIGNED NOT NULL,
            bodega_id INT UNSIGNED NOT NULL,
            destino_id INT UNSIGNED NULL COMMENT 'La bodega que recibe un traslado',
            origen_id BIGINT UNSIGNED NULL COMMENT 'El movimiento que devuelve',
            cantidad DECIMAL(14,4) NOT NULL,
            costo_unitario DECIMAL(18,2) NOT NULL DEFAULT 0 COMMENT 'El digitado, sin impuesto',
            impuesto DECIMAL(5,2) NOT NULL DEFAULT 0 COMMENT 'Porcentaje',
            suma_impuesto TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1: hace parte del costo',
            costo_total DECIMAL(18,2) NOT NULL DEFAULT 0 COMMENT 'Lo que entra al kardex; 0 si lo calcula el sistema',
            CONSTRAINT fk_kardex_lineas_documento FOREIGN KEY (documento_id) REFERENCES kardex_documentos (id),
            CONSTRAINT fk_kardex_lineas_articulo FOREIGN KEY (articulo_id) REFERENCES kardex_articulos (id),
            CONSTRAINT fk_kardex_lineas_bodega FOREIGN KEY (bodega_id) REFERENCES kardex_bodegas (id),
            CONSTRAINT fk_kardex_lineas_destino FOREIGN KEY (destino_id) REFERENCES kardex_bodegas (id)",
        'kardex_movimientos' => "
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY COMMENT 'También es el orden',
            documento_id INT UNSIGNED NOT NULL,
            linea_id INT UNSIGNED NULL,
            fecha DATE NOT NULL,
            articulo_id INT UNSIGNED NOT NULL,
            bodega_id INT UNSIGNED NOT NULL,
            flujo VARCHAR(11) NOT NULL,
            clase VARCHAR(14) NOT NULL DEFAULT 'normal' COMMENT 'normal, reversion o regularizacion (solo valor)',
            cantidad DECIMAL(14,4) NOT NULL COMMENT 'Con signo',
            valor DECIMAL(18,2) NOT NULL COMMENT 'Con signo',
            metodo VARCHAR(8) NOT NULL COMMENT 'El de la bodega ese día',
            revierte_id BIGINT UNSIGNED NULL,
            origen_id BIGINT UNSIGNED NULL COMMENT 'El movimiento que devuelve una devolución',
            KEY idx_kardex_movimientos_saldo (articulo_id, bodega_id, flujo, fecha),
            KEY idx_kardex_movimientos_fecha (fecha),
            CONSTRAINT fk_kardex_movimientos_documento FOREIGN KEY (documento_id) REFERENCES kardex_documentos (id),
            CONSTRAINT fk_kardex_movimientos_linea FOREIGN KEY (linea_id) REFERENCES kardex_lineas (id),
            CONSTRAINT fk_kardex_movimientos_articulo FOREIGN KEY (articulo_id) REFERENCES kardex_articulos (id),
            CONSTRAINT fk_kardex_movimientos_bodega FOREIGN KEY (bodega_id) REFERENCES kardex_bodegas (id),
            CONSTRAINT fk_kardex_movimientos_revierte FOREIGN KEY (revierte_id) REFERENCES kardex_movimientos (id),
            CONSTRAINT fk_kardex_movimientos_origen FOREIGN KEY (origen_id) REFERENCES kardex_movimientos (id)",
        'kardex_capas' => "
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            movimiento_id BIGINT UNSIGNED NOT NULL COMMENT 'El que escribió la fila',
            salida_id BIGINT UNSIGNED NOT NULL,
            entrada_id BIGINT UNSIGNED NULL COMMENT 'De cuál entrada salió; nulo en promedio o si no había',
            provisional TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1: salió sin existencia, a un costo por corregir',
            cantidad DECIMAL(14,4) NOT NULL COMMENT 'Más, tomada; menos, devuelta',
            valor DECIMAL(18,2) NOT NULL,
            CONSTRAINT fk_kardex_capas_movimiento FOREIGN KEY (movimiento_id) REFERENCES kardex_movimientos (id),
            CONSTRAINT fk_kardex_capas_salida FOREIGN KEY (salida_id) REFERENCES kardex_movimientos (id),
            CONSTRAINT fk_kardex_capas_entrada FOREIGN KEY (entrada_id) REFERENCES kardex_movimientos (id)",
    ];

    /** codigo, nombre, naturaleza, costo, pide_tercero, pide_soporte, inicial */
    private const TIPOS = [
        ['COM', 'Compra', 'entrada', 'digitado', 1, 1, 0],
        ['DON', 'Donación', 'entrada', 'digitado', 1, 1, 0],
        ['DCO', 'Devolución de un consumo', 'entrada', 'origen', 0, 0, 0],
        ['AJP', 'Ajuste positivo', 'entrada', 'digitado', 0, 0, 0],
        ['INI', 'Inventario inicial', 'entrada', 'digitado', 0, 0, 1],
        ['PRO', 'Producción', 'entrada', 'digitado', 0, 0, 0],
        ['CON', 'Consumo', 'salida', 'calculado', 0, 0, 0],
        ['VEN', 'Venta', 'salida', 'calculado', 1, 0, 0],
        ['DPR', 'Devolución a proveedor', 'salida', 'origen', 0, 0, 0],
        ['AJN', 'Ajuste negativo', 'salida', 'calculado', 0, 0, 0],
        ['BAJ', 'Baja', 'salida', 'calculado', 0, 0, 0],
        ['TRA', 'Traslado entre bodegas', 'traslado', 'calculado', 0, 0, 0],
        ['REV', 'Reversión', 'correccion', 'origen', 0, 0, 0],
        ['ANU', 'Anulación', 'correccion', 'origen', 0, 0, 0],
    ];

    private const UNIDADES = [['UNIDAD', 'UN', 0], ['CAJA', 'CJ', 0], ['PAQUETE', 'PQ', 0], ['KILOGRAMO', 'kg', 1], ['LITRO', 'L', 1], ['METRO', 'm', 1], ['GALÓN', 'gal', 1]];

    private const CATEGORIAS = ['PAPELERÍA', 'ASEO Y CAFETERÍA', 'FERRETERÍA', 'OTROS'];

    public function up(){
        foreach (self::TABLAS as $tabla => $columnas) {
            $this->con->update("CREATE TABLE IF NOT EXISTS {$tabla} ({$columnas}) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci", []);
        }
        $this->con->update('INSERT IGNORE INTO kardex_parametros (id) VALUES (1)', []);
        foreach (self::TIPOS as $tipo) {
            $this->con->update('INSERT IGNORE INTO kardex_tipos (codigo, nombre, naturaleza, costo, pide_tercero, pide_soporte, inicial) VALUES (?, ?, ?, ?, ?, ?, ?)', $tipo);
        }
        foreach (self::UNIDADES as $unidad) {
            $this->con->update('INSERT IGNORE INTO kardex_unidades (nombre, sigla, decimales) VALUES (?, ?, ?)', $unidad);
        }
        foreach (self::CATEGORIAS as $categoria) {
            $this->con->update('INSERT IGNORE INTO kardex_categorias (nombre) VALUES (?)', [$categoria]);
        }
    }

    /** No se borran: pueden tener las pruebas que se hicieron. */
    public function down(){}
};
