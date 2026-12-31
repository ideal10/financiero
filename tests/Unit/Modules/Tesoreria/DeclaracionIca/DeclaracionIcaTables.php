<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\DeclaracionIca;

use Illuminate\Database\Connection;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base temporal con declaraciones de ICA:
 *
 * - 1: del 900, dos actividades, pagada con el recibo 10; con descuento, saldo a
 *   favor y retenciones;
 * - 2: del 901, de 300 en tres cuotas, con dos recibos (20 y 21) de 100 y uno anulado;
 * - 3: del 901, pagada con el recibo 30, pero guardada como pendiente;
 * - 4: del 900, anulada, con el recibo 40 activo;
 * - 5: del 902, que no está en terceros, sin valor a pagar;
 * - 6: del 900, sin actividades ni liquidación, pendiente;
 * - 7: reversada: tiene además su fila '401'.
 */
trait DeclaracionIcaTables
{
    use ThrowawayDatabase;

    private function icaDatabase(): Connection
    {
        $con = $this->throwawayDatabase();
        $columns = implode(', ', array_map(
            static fn (string $column): string => "{$column} DOUBLE NOT NULL DEFAULT 0",
            ['industria', 'avisos', 'bomberil', 'retenciones', 'sanciones', 'intereses', 'antivigant', 'antivigact', 'saldofavor', 'vadescuento', 'valordescuento',
                ...array_map(static fn (string $line): string => "formulario_id{$line}", ['22', '24', '26', '28', '32', '36', '36a', '36b', '36c', '37', '37a', '37b', '37c', '39'])],
        ));
        $base = implode(', ', array_map(static fn (int $line): string => sprintf('formulario_id%02d DOUBLE NOT NULL DEFAULT 0', $line), range(8, 19)));
        foreach ([
            "CREATE TABLE tesoindustria (id_industria DOUBLE NOT NULL, fecha DATE NOT NULL, ageliquidado VARCHAR(4) NOT NULL, tercero VARCHAR(40) NOT NULL, valortotal DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, ncuotas TINYINT NOT NULL DEFAULT 1, tipo VARCHAR(2) NOT NULL DEFAULT '2', numcorreccion VARCHAR(50) NOT NULL DEFAULT '', consorciounion VARCHAR(1) NOT NULL DEFAULT 'N', actividadespat VARCHAR(1) NOT NULL DEFAULT 'N', nestablecimientos INT NOT NULL DEFAULT 1, tipo_mov VARCHAR(3) NOT NULL DEFAULT '201', tipoingreso VARCHAR(2) NOT NULL DEFAULT '01', fecha_reversion DATE NULL, concepto_reversion TEXT NULL, PRIMARY KEY (id_industria, tipo_mov))",
            "CREATE TABLE tesoindustria_det (id_industria DOUBLE NOT NULL PRIMARY KEY, valortotal DOUBLE NOT NULL DEFAULT 0, estado VARCHAR(1) NOT NULL DEFAULT '', {$columns})",
            "CREATE TABLE tesoindustria_gra (idgravable INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_industria DOUBLE NOT NULL, {$base})",
            'CREATE TABLE tesoindustria_san (idsanciones INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_industria DOUBLE NOT NULL, dndescuentos VARCHAR(200) NOT NULL, dporcentajes DOUBLE NOT NULL, ddesvalores DOUBLE NOT NULL)',
            'CREATE TABLE tesoindustria_ciiu (id_industria FLOAT NOT NULL, codigociiu VARCHAR(8) NOT NULL, tarifa DOUBLE NOT NULL, ingreso DOUBLE NOT NULL, valor DOUBLE NOT NULL, PRIMARY KEY (id_industria, codigociiu))',
            'CREATE TABLE codigosciiu (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(10) NOT NULL, nombre VARCHAR(350) NOT NULL, version FLOAT NOT NULL)',
            'CREATE TABLE tesoreciboscaja (id_recibos FLOAT NOT NULL PRIMARY KEY, id_recaudo DOUBLE NOT NULL, fecha DATE NOT NULL, valor DOUBLE NOT NULL, tipo VARCHAR(10) NOT NULL, estado VARCHAR(1) NOT NULL, ajuste_tipo VARCHAR(5) NOT NULL DEFAULT \'\', ajuste_valor DOUBLE NOT NULL DEFAULT 0)',
            'CREATE TABLE tesoestablecimiento (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cedulanit INT NOT NULL, razonsocial VARCHAR(100) NOT NULL, direccion VARCHAR(50) NOT NULL, telefono INT NOT NULL, correo VARCHAR(100) NOT NULL, estado VARCHAR(1) NOT NULL)',
            'CREATE TABLE docindentidad (id_tipodocid VARCHAR(4) NOT NULL PRIMARY KEY, nombre VARCHAR(80) NOT NULL)',
            "CREATE TABLE terceros (cedulanit VARCHAR(30) NOT NULL PRIMARY KEY, tipodoc VARCHAR(4) NOT NULL DEFAULT '13', persona INT NOT NULL DEFAULT 1, nombre1 VARCHAR(50) NOT NULL DEFAULT '', nombre2 VARCHAR(50) NOT NULL DEFAULT '', apellido1 VARCHAR(50) NOT NULL DEFAULT '', apellido2 VARCHAR(50) NOT NULL DEFAULT '', razonsocial VARCHAR(200) NOT NULL DEFAULT '', direccion VARCHAR(80) NOT NULL DEFAULT '', telefono VARCHAR(20) NOT NULL DEFAULT '', celular VARCHAR(20) NOT NULL DEFAULT '', email VARCHAR(80) NOT NULL DEFAULT '')",
            'CREATE TABLE tesobancosctas (cuenta VARCHAR(20) NOT NULL, tercero VARCHAR(30) NOT NULL, ncuentaban VARCHAR(50) NOT NULL)',

            "INSERT INTO docindentidad VALUES ('13', 'Cedula Ciudadania'), ('31', 'Nit')",
            "INSERT INTO terceros VALUES ('900', '31', 1, '', '', '', '', 'TIENDA <b>UNO</b>', 'CALLE 1', '0', '310', 'uno@x.co'), ('901', '13', 2, 'ANA', '', 'DÍAZ', '', '', 'CALLE 2', '601', '', '')",
            "INSERT INTO tesoestablecimiento (cedulanit, razonsocial, direccion, telefono, correo, estado) VALUES (900, 'CERRADO', 'VIEJA', 1, '', 'N'), (900, 'LA TIENDA', 'CARRERA 9', 0, '', 'S'), (0, 'SIN DOCUMENTO', 'OTRA', 5, '', 'S')",
            "INSERT INTO codigosciiu (codigo, nombre, version) VALUES ('4711', 'Comercio al por menor', 4), ('4711', '4711 comercio viejo', 0), ('0111', '0111 cultivo de cereales', 0)",

            "INSERT INTO tesoindustria (id_industria, fecha, ageliquidado, tercero, valortotal, estado, ncuotas) VALUES (1, '2026-02-01', '2025', '900', 1000, 'P', 1), (2, '2026-02-10', '2025', '901', 300, 'S', 3), (3, '2026-03-01', '2025', '901', 50, 'S', 1), (4, '2026-03-02', '2024', '900', 70, 'N', 1), (5, '2025-12-01', '2024', '902', 0, 'S', 1), (6, '2026-04-01', '', '900', 80, 'S', 1), (7, '2026-04-02', '2025', '901', 90, 'R', 1)",
            "INSERT INTO tesoindustria (id_industria, fecha, ageliquidado, tercero, valortotal, estado, tipo_mov, fecha_reversion, concepto_reversion) VALUES (7, '2026-04-03', '2025', '901', 90, 'R', '401', '2026-04-03', 'Mal liquidada')",
            // 900 + 200 + 100 - 50 (saldo a favor) - 60 (retenciones) - 90 (descuento, el 10 %) = 1000
            'INSERT INTO tesoindustria_det (id_industria, industria, avisos, bomberil, formulario_id32, retenciones, vadescuento, valordescuento, formulario_id36, formulario_id36a) VALUES (1, 900, 200, 100, 50, 60, 10, 90, 90, 90)',
            'INSERT INTO tesoindustria_det (id_industria, industria, avisos, sanciones) VALUES (2, 240, 30, 30), (3, 50, 0, 0), (4, 70, 0, 0), (5, 0, 0, 0), (7, 90, 0, 0)',
            'INSERT INTO tesoindustria_gra (id_industria, formulario_id08, formulario_id16) VALUES (1, 100000, 90000)',
            "INSERT INTO tesoindustria_san (id_industria, dndescuentos, dporcentajes, ddesvalores) VALUES (2, 'EXTEMPORANEIDAD', 5, 30)",
            "INSERT INTO tesoindustria_ciiu VALUES (1, '4711', 5, 60000, 600), (1, '0111', 10, 30000, 300), (2, '4711', 5, 48000, 240), (3, '4711', 5, 10000, 0), (4, '4711', 5, 14000, 70)",
            "INSERT INTO tesoreciboscaja (id_recibos, id_recaudo, fecha, valor, tipo, estado) VALUES (10, 1, '2026-02-02', 1000, '2', 'S'), (20, 2, '2026-02-11', 100, '2', 'S'), (21, 2, '2026-03-11', 100, '2', 'S'), (22, 2, '2026-03-11', 100, '2', 'N'), (30, 3, '2026-03-05', 50, '2', 'S'), (40, 4, '2026-03-06', 70, '2', 'S'), (50, 1, '2026-03-06', 999, '3', 'S')",
        ] as $sql) {
            $con->query($sql);
        }

        return $this->throwawayConnection();
    }
}
