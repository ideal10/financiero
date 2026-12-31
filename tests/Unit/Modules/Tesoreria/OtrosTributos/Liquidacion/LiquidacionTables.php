<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\OtrosTributos\Liquidacion;

use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionCatalog;
use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionForm;
use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionRecorder;
use Modules\Tesoreria\OtrosTributos\Liquidacion\LiquidacionRepository;
use Modules\Tesoreria\OtrosTributos\Liquidacion\NuevaLiquidacion;
use mysqli;
use Tests\Unit\Modules\Tesoreria\IngresosInternos\LiquidacionTables as IngresosInternosTables;

/**
 * Las tablas de la liquidación de ingresos internos (que comparte los
 * ingresos, conceptos, secciones y terceros; ver ese trait) más las propias de
 * otros tributos, con las columnas de las de producción:
 * - el ingreso 14 Copias tiene precio fijo de 2500; 13, 16 y 19, valor libre;
 *   y 17 Sin precio no tiene ninguno;
 * - las liquidaciones 10 (activa, 1000.5 en dos ingresos), 12 (pagada por el
 *   recibo 1), 13 (activa, pero con el recibo activo 2), 14 (anulada), 15
 *   (reversada) y 16 (activa: su recibo 3 está anulado, y el 4 es de
 *   industria y comercio);
 * - la 12 tiene la factura electrónica AC-7.
 */
trait LiquidacionTables
{
    use IngresosInternosTables {
        settlementDatabase as private sharedDatabase;
    }

    private function settlementDatabase(): mysqli
    {
        $con = $this->sharedDatabase();
        $accounts = '(id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100), codigo_auxiliar VARCHAR(20), nombre VARCHAR(600), nombre_auxiliar VARCHAR(200), dependencia VARCHAR(3), tipo VARCHAR(1))';
        foreach ([
            // Las que lee CatalogoRubros para armar el rubro.
            "CREATE TABLE cuentasccpet {$accounts}",
            "CREATE TABLE cuentasingresosccpet {$accounts}",
            'ALTER TABLE configbasica ADD meta INT NOT NULL DEFAULT 0',
            'CREATE TABLE ccpet_parametros_rubro (tipo VARCHAR(20), cuenta INT, fuente INT, dependencia INT, vigencia INT, medio_pago INT, indicador INT, bpin INT, meta INT, subprograma INT)',
            'CREATE TABLE ccpproyectospresupuesto (codigo VARCHAR(50), nombre VARCHAR(200))',
            'CREATE TABLE plan_banco_proyectos (id INT, bpin VARCHAR(50), objeto VARCHAR(200))',
            'CREATE TABLE ccpetprogramas (codigo VARCHAR(10), codigo_subprograma VARCHAR(10))',
            'CREATE TABLE ccpet_vigenciadelgasto (codigo VARCHAR(50), nombre VARCHAR(300))',
            'CREATE TABLE ccpetproductos (codigo_indicador VARCHAR(20), indicador_producto VARCHAR(200))',
            "ALTER TABLE configbasica ADD depto VARCHAR(7) NOT NULL DEFAULT '50', ADD mnpio VARCHAR(7) NOT NULL DEFAULT '223'",
            "ALTER TABLE terceros ADD codver VARCHAR(1) NOT NULL DEFAULT '', ADD direccion VARCHAR(100) NOT NULL DEFAULT '', ADD telefono VARCHAR(20) NOT NULL DEFAULT '', ADD celular VARCHAR(20) NOT NULL DEFAULT '', ADD email VARCHAR(80) NOT NULL DEFAULT '', ADD depto VARCHAR(7) NOT NULL DEFAULT '', ADD mnpio VARCHAR(7) NOT NULL DEFAULT ''",
            "UPDATE terceros SET codver = '1', direccion = 'CALLE 1', telefono = '601', celular = '300', email = 'meta@example.org' WHERE cedulanit = '892'",
            'CREATE TABLE danemnpio (danedpto VARCHAR(7) NOT NULL, danemnpio VARCHAR(7) NOT NULL, nom_mnpio VARCHAR(100) NOT NULL)',
            "INSERT INTO danemnpio VALUES ('50', '223', 'CUBARRAL')",
            'CREATE TABLE tesoingresos_precios (ingreso VARCHAR(4) NOT NULL, precio DOUBLE NOT NULL, fecha DATETIME NOT NULL, estado VARCHAR(1) NOT NULL, PRIMARY KEY (ingreso, precio, fecha, estado))',
            "INSERT INTO tesoingresos_precios VALUES ('13', 0, '2026-01-01', 'S'), ('14', 2000, '2025-01-01', 'N'), ('14', 2500, '2026-01-01', 'S'), ('16', 0, '2026-01-01', 'S'), ('19', 0, '2026-01-01', 'S')",
            "INSERT INTO tesoingresos (codigo, nombre, tipo, estado, gravado, is_tercero, is_cuenta) VALUES ('17', 'Sin precio', 'S', 'S', 'S', 2, 2)",
            "INSERT INTO tesoingresos_det (codigo, concepto, modulo, tipoconce, porcentaje, cuentapres, cuenta_clasificadora, estado, vigencia, fuente, seccion) VALUES ('17', '102', '4', 'C', '100', '1.1.02.01', '', 'S', '2026', '1.2.3', '16')",
            "INSERT INTO tesoingresos_fuentes (codigo, fuente, estado) VALUES ('16', '1.2.3', 'S'), ('17', '1.2.3', 'S')",
            "INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial, asociado_a, destino_compra) VALUES
                ('103', 'C', 'N', '1307', '02', 'S', 'N', 'S', '4', '2020-01-01', '', ''), ('103', 'C', 'N', '4120', '02', 'N', 'S', 'S', '4', '2020-01-01', '', '')",
            'CREATE TABLE tesorecaudos (id_recaudo FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_comp FLOAT NOT NULL, fecha DATE NOT NULL, vigencia VARCHAR(4) NOT NULL, tercero VARCHAR(40) NOT NULL, valortotal DOUBLE NOT NULL, concepto VARCHAR(250) NOT NULL, estado VARCHAR(1) NOT NULL, fecha_reversion DATE DEFAULT NULL, concepto_reversion TEXT DEFAULT NULL)',
            'CREATE TABLE tesorecaudos_det (id_det FLOAT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recaudo FLOAT NOT NULL, ingreso VARCHAR(5) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL, fuente VARCHAR(30) NOT NULL)',
            "CREATE TABLE tesoreciboscaja_cuentas (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_recibo INT NOT NULL, orden TINYINT NOT NULL, cuenta VARCHAR(30) NOT NULL, numero VARCHAR(50) NOT NULL, valor DOUBLE NOT NULL)",
            "CREATE TABLE tesoreciboscaja (id_recibos FLOAT NOT NULL PRIMARY KEY, id_recaudo DOUBLE NOT NULL, fecha DATE NOT NULL, recaudado VARCHAR(8) NOT NULL, cuentacaja VARCHAR(30) NOT NULL DEFAULT '', cuentabanco VARCHAR(30) NOT NULL DEFAULT '', estado VARCHAR(1) NOT NULL, tipo VARCHAR(10) NOT NULL)",
            'CREATE TABLE tesorecaudo_factura_elec (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_tesorecaudo INT NOT NULL, factura_electronica VARCHAR(30) NOT NULL)',
            'CREATE TABLE codigosbarras (tipo VARCHAR(2) NOT NULL, codigo VARCHAR(13) NOT NULL, estado VARCHAR(2) NOT NULL, codini VARCHAR(4) NOT NULL)',
            'CREATE TABLE usuarios (id_usu INT NOT NULL PRIMARY KEY, nom_usu VARCHAR(100) NOT NULL)',
            "INSERT INTO usuarios VALUES (3, 'JANE DOE')",
            'CREATE TABLE teso_funciones (id INT NOT NULL PRIMARY KEY, nombre VARCHAR(50) NOT NULL)',
            'CREATE TABLE teso_auditoria (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, teso_funciones_id INT NOT NULL, accion TEXT, usuario VARCHAR(25) NOT NULL, consecutivo VARCHAR(30))',
            "INSERT INTO teso_funciones VALUES (4, 'Otros Recaudos')",
            "INSERT INTO teso_auditoria (teso_funciones_id, accion, usuario, consecutivo) VALUES (4, 'Crear', 'VIEJO', '10')",
            "INSERT INTO tesorecaudos (id_recaudo, id_comp, fecha, vigencia, tercero, valortotal, concepto, estado, fecha_reversion, concepto_reversion) VALUES
                (10, 0, '2026-03-01', '2026', '892', 1000.5, 'Arriendo de marzo', 'S', NULL, NULL), (12, 0, '2026-03-03', '2026', '892', 100, 'Ya pagada', 'P', NULL, NULL),
                (13, 0, '2026-03-04', '2026', '8925', 200, 'Con recibo activo', 'S', NULL, NULL), (14, 0, '2026-03-05', '2026', '892', 300, 'Anulada', 'N', NULL, NULL),
                (15, 0, '2026-03-06', '2026', '892', 400, 'Reversada', 'R', '2026-03-20', 'Error'), (16, 0, '2026-03-07', '2026', '1007', 50, 'Recibo anulado', 'S', NULL, NULL)",
            "INSERT INTO tesorecaudos_det (id_recaudo, ingreso, valor, estado, fuente) VALUES (10, '13', 998.5, 'S', ''), (10, '14', 2, 'S', ''), (12, '13', 100, 'S', ''), (13, '13', 200, 'S', ''), (14, '13', 300, 'S', ''), (15, '13', 400, 'S', ''), (16, '13', 50, 'S', '')",
            "INSERT INTO tesoreciboscaja (id_recibos, id_recaudo, fecha, recaudado, cuentacaja, cuentabanco, estado, tipo) VALUES (1, 12, '2026-03-08', 'banco', '1105', '1306', 'S', '3'), (2, 13, '2026-03-08', 'caja', '4110', '1306', 'S', '3'), (3, 16, '2026-03-08', 'banco', '', '1306', 'N', '3'), (4, 16, '2026-03-08', 'banco', '', '1306', 'S', '2')",
            "INSERT INTO tesorecaudo_factura_elec (id_tesorecaudo, factura_electronica) VALUES (12, 'AC-6'), (12, 'AC-7')",
        ] as $sql) {
            $con->query($sql);
        }

        return $con;
    }

    private function catalog(): LiquidacionCatalog
    {
        return new LiquidacionCatalog($this->throwawayConnection());
    }

    private function repository(): LiquidacionRepository
    {
        return new LiquidacionRepository($this->throwawayConnection());
    }

    private function recorder(mysqli $con): LiquidacionRecorder
    {
        return new LiquidacionRecorder($con, $this->catalog());
    }

    /**
     * Lo que envía Crear, con lo que se cambie.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function posted(array $input = []): array
    {
        $input += [
            'fecha' => '2026-03-10', 'tercero' => '892', 'concepto' => 'Arriendo de abril',
            'lineas' => [['ingreso' => '13', 'cantidad' => '', 'valor' => '600.25'], ['ingreso' => '14', 'cantidad' => '2', 'valor' => '5000']],
        ];
        $input['lineas'] = is_array($input['lineas']) ? json_encode($input['lineas']) : $input['lineas'];

        return $input;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function settlement(array $input = []): NuevaLiquidacion
    {
        return (new LiquidacionForm($this->catalog()))->settlement($this->posted($input));
    }
}
