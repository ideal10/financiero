<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\PresupuestoInicial;

use App\Audit\AuditContext;
use Illuminate\Database\Connection;
use Modules\Presupuesto\PresupuestoInicial\CapturaInicialQuery;
use Modules\Presupuesto\PresupuestoInicial\CapturaInicialRecorder;
use Modules\Presupuesto\SeleccionCuentas\CatalogoPresupuestal;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base desechable para Inicial de ingresos y de gastos, con las columnas de
 * producción de las tablas que se escriben, en modo estricto.
 *
 * Catálogo de ingresos (versión 2; la 1 es vieja): 1, 1.1, 1.1.01 y 1.1.02
 * (A), 1.2 (A, sin seleccionadas debajo), 1.1.01.01 Predial, 1.1.01.02
 * Industria y 1.1.02.01 Tasas (C); el auxiliar por consecutivo 1.1.01.02-01
 * Avisos y el auxiliar por CPC 1.1.02.01-83111 Consultoría, de la 16.
 * Seleccionadas: la 16 tiene 1.1.01.01, 1.1.01.02-01 y 1.1.02.01-83111; la
 * 21, 1.1.01.01.
 *
 * Capturado en 2026, vigencia del gasto 1: en la 16 con situación de fondos
 * 1.1.01.01 = 1000 (1.2.1) + 500 (1.3.2), 1.1.01.02-01 = 200, el CPC 83111
 * de 1.1.02.01 = 300 y 1.1.01.09 (no seleccionada) = 40; sin situación de
 * fondos 1.1.01.01 = 70; en la 21, 1.1.01.01 = 900; en 2025, 5.
 *
 * Gastos: 2.1 Funcionamiento, 2.1.1 (A), 2.1.1.01 Sueldos (C), 2.2 Servicio
 * de la deuda (A), 2.2.1 Intereses (C), 2.3 (A, sin seleccionadas); la 16
 * tiene 2.1.1.01 y 2.2.1, con 800 y 100 en 2026 (1.2.1, con situación de
 * fondos).
 */
trait CapturaInicialDatabase
{
    use ThrowawayDatabase;

    private Connection $db;

    private function capturaDatabase(): void
    {
        $this->throwawayDatabase();
        $this->db = $this->throwawayConnection();
        $this->db->statement("SET SESSION sql_mode = 'STRICT_TRANS_TABLES'");
        $catalogo = fn (string $tabla): string => "CREATE TABLE {$tabla} (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100) NOT NULL, nombre VARCHAR(600) NOT NULL, tipo VARCHAR(1) NOT NULL,
            nivel INT NOT NULL, version INT NOT NULL, codigo_auxiliar VARCHAR(100) NULL, nombre_auxiliar VARCHAR(1000) NULL, dependencia VARCHAR(3) NULL,
            cpc TINYINT NOT NULL DEFAULT 0)";
        $seleccionadas = fn (string $tabla): string => "CREATE TABLE {$tabla} (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100) NOT NULL, nombre VARCHAR(600) NOT NULL, tipo VARCHAR(1) NOT NULL, nivel INT(2) NOT NULL,
            user VARCHAR(50) NOT NULL, dependencia VARCHAR(3) NOT NULL DEFAULT '01')";
        foreach ([
            "CREATE TABLE auditoria (
                id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
                accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir') DEFAULT NULL, ip VARCHAR(100) NOT NULL,
                nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL
            )",
            "CREATE TABLE ccpetinicialing (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(45) NOT NULL, fuente VARCHAR(45) NOT NULL, seccion_presupuestal VARCHAR(45) NOT NULL,
                vigencia_gasto VARCHAR(45) NOT NULL, medio_pago VARCHAR(45) NOT NULL, vigencia VARCHAR(4) NOT NULL, producto_servicio VARCHAR(45) NOT NULL,
                valor DOUBLE NOT NULL, finalizar ENUM('N','S','F') NOT NULL, cuenta_cuin VARCHAR(100) NULL
            )",
            "CREATE TABLE ccpet_destinoespecifico (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(100) NOT NULL, fuente VARCHAR(100) NOT NULL, seccion VARCHAR(10) NOT NULL,
                destinacion_especifica CHAR(1) NOT NULL DEFAULT 'S', tiponorma VARCHAR(10) NOT NULL, numeronorma VARCHAR(500) NOT NULL, fechanorma DATE NULL,
                detalle_sectorial CHAR(2) NOT NULL DEFAULT '0', politica_publica VARCHAR(4) NOT NULL DEFAULT '1', id_entidad INT NOT NULL
            )",
            $catalogo('cuentasingresosccpet'),
            $catalogo('cuentasccpet'),
            $seleccionadas('cuentasingresosccpetseleccionadas'),
            $seleccionadas('cuentasgastosccpetseleccionadas'),
            "CREATE TABLE ccpetinicialgastosfun (
                id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(45) NOT NULL, fuente VARCHAR(45) NOT NULL, seccion_presupuestal VARCHAR(45) NOT NULL,
                vigencia_gasto VARCHAR(45) NOT NULL, medio_pago VARCHAR(45) NOT NULL, vigencia VARCHAR(4) NOT NULL, producto_servicio VARCHAR(45) NOT NULL,
                valor DOUBLE NOT NULL, finalizar ENUM('N','S','F') NOT NULL, area VARCHAR(10) NULL
            )",
            'CREATE TABLE admbloqueoanio (anio VARCHAR(4), bloqueado VARCHAR(1))',
            'CREATE TABLE pptoseccion_presupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_seccion_presupuestal VARCHAR(5), nombre VARCHAR(200), estado VARCHAR(1), vigencia INT, id_unidad_ejecutora VARCHAR(5))',
            'CREATE TABLE pptouniejecu (id_cc VARCHAR(5), nombre VARCHAR(200))',
            'CREATE TABLE ccpet_vigenciadelgasto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(50), nombre VARCHAR(300))',
            'CREATE TABLE ccpparametroscuipo (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(10), nombre VARCHAR(100), tipo INT, estado VARCHAR(1))',
            'CREATE TABLE ccpet_politicapublica (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(50), nombre VARCHAR(300))',
            'CREATE TABLE ccpet_cuin (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_entidad INT, nit VARCHAR(15), nombre VARCHAR(100))',
            'CREATE TABLE ccpet_fuentes_cuipo (codigo_fuente VARCHAR(50), nombre VARCHAR(200))',
            'CREATE TABLE ccpet_parametros_rubro (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, tipo VARCHAR(20), cuenta INT, fuente INT, dependencia INT, vigencia INT, medio_pago INT, indicador INT, bpin INT, meta INT, subprograma INT)',
            'CREATE TABLE configbasica (meta INT)',
            'CREATE TABLE ccpproyectospresupuesto (codigo VARCHAR(50), nombre VARCHAR(200))',
            'CREATE TABLE plan_banco_proyectos (id INT, bpin VARCHAR(50), objeto VARCHAR(200))',
            'CREATE TABLE ccpetprogramas (codigo VARCHAR(10), codigo_subprograma VARCHAR(10))',
            'CREATE TABLE ccpetproductos (codigo_indicador VARCHAR(20), indicador_producto VARCHAR(200))',
        ] as $sql) {
            $this->db->statement($sql);
        }

        $cuenta = fn (string $codigo, string $nombre, string $tipo, int $nivel, array $extra = []): array => [
            'codigo' => $codigo, 'nombre' => $nombre, 'tipo' => $tipo, 'nivel' => $nivel, 'version' => 2,
            'codigo_auxiliar' => null, 'nombre_auxiliar' => null, 'dependencia' => null, 'cpc' => 0, ...$extra,
        ];
        $this->db->table('cuentasingresosccpet')->insert([
            $cuenta('1', 'Ingresos', 'A', 1),
            $cuenta('1.1', 'Ingresos corrientes', 'A', 2),
            $cuenta('1.1.01', 'Tributarios', 'A', 3),
            $cuenta('1.1.01.01', 'Predial', 'C', 4),
            $cuenta('1.1.01.02', 'Industria', 'C', 4),
            $cuenta('1.1.01.02', 'Industria', 'C', 4, ['codigo_auxiliar' => '01', 'nombre_auxiliar' => 'Avisos', 'dependencia' => '16']),
            $cuenta('1.1.02', 'No tributarios', 'A', 3),
            $cuenta('1.1.02.01', 'Tasas', 'C', 4, ['cpc' => 1]),
            $cuenta('1.1.02.01', 'Tasas', 'C', 4, ['codigo_auxiliar' => '83111', 'nombre_auxiliar' => 'Consultoría', 'dependencia' => '16', 'cpc' => 1]),
            $cuenta('1.2', 'Recursos de capital', 'A', 2),
            $cuenta('1.9', 'Vieja', 'A', 2, ['version' => 1]),
        ]);
        $seleccionada = fn (string $codigo, string $nombre, string $dependencia): array => [
            'codigo' => $codigo, 'nombre' => $nombre, 'tipo' => 'C', 'nivel' => 4, 'user' => 'admin', 'dependencia' => $dependencia,
        ];
        $this->db->table('cuentasingresosccpetseleccionadas')->insert([
            $seleccionada('1.1.02.01-83111', 'Tasas - Consultoría', '16'),
            $seleccionada('1.1.01.01', 'Predial', '16'),
            $seleccionada('1.1.01.02-01', 'Industria - Avisos', '16'),
            $seleccionada('1.1.01.01', 'Predial', '21'),
        ]);
        $this->db->table('admbloqueoanio')->insert([['anio' => '2025', 'bloqueado' => 'S'], ['anio' => '2026', 'bloqueado' => 'N'], ['anio' => '2027', 'bloqueado' => 'N']]);
        $this->db->table('pptoseccion_presupuestal')->insert([
            ['id_seccion_presupuestal' => '21', 'nombre' => 'Fondo local de salud', 'estado' => 'S', 'vigencia' => 2026, 'id_unidad_ejecutora' => '16'],
            ['id_seccion_presupuestal' => '16', 'nombre' => 'Administración central', 'estado' => 'S', 'vigencia' => 2026, 'id_unidad_ejecutora' => '16'],
            ['id_seccion_presupuestal' => '17', 'nombre' => 'Inactiva', 'estado' => 'N', 'vigencia' => 2026, 'id_unidad_ejecutora' => '16'],
        ]);
        $this->db->table('pptouniejecu')->insert(['id_cc' => '16', 'nombre' => 'Unidad central']);
        $this->db->table('ccpet_vigenciadelgasto')->insert([['codigo' => '1', 'nombre' => 'VIGENCIA ACTUAL'], ['codigo' => '2', 'nombre' => 'RESERVAS']]);
        $this->db->table('ccpparametroscuipo')->insert([
            ['codigo' => '0', 'nombre' => 'NO APLICA', 'tipo' => 1, 'estado' => 'S'],
            ['codigo' => '10', 'nombre' => 'FLS', 'tipo' => 1, 'estado' => 'S'],
            ['codigo' => '2', 'nombre' => 'FSRI', 'tipo' => 1, 'estado' => 'S'],
            ['codigo' => '3', 'nombre' => 'Inactivo', 'tipo' => 1, 'estado' => 'N'],
            ['codigo' => '0', 'nombre' => 'NO APLICA', 'tipo' => 2, 'estado' => 'S'],
            ['codigo' => '2', 'nombre' => 'ACUERDO', 'tipo' => 2, 'estado' => 'S'],
        ]);
        $this->db->table('ccpet_politicapublica')->insert([['codigo' => '1000', 'nombre' => 'NO APLICA'], ['codigo' => '8111', 'nombre' => 'Posconflicto']]);
        $this->db->table('ccpet_cuin')->insert([['id_entidad' => 7, 'nit' => '899999', 'nombre' => 'Ministerio de Salud'], ['id_entidad' => 8, 'nit' => '800111', 'nombre' => 'Gobernación']]);
        $this->db->table('ccpet_fuentes_cuipo')->insert([['codigo_fuente' => '1.3.2', 'nombre' => 'SGP'], ['codigo_fuente' => '1.2.1', 'nombre' => 'ICLD']]);
        $this->db->table('cuentasccpet')->insert([
            $cuenta('2.1', 'Funcionamiento', 'A', 2),
            $cuenta('2.1.1', 'Gastos de personal', 'A', 3),
            $cuenta('2.1.1.01', 'Sueldos', 'C', 4),
            $cuenta('2.2', 'Servicio de la deuda', 'A', 2),
            $cuenta('2.2.1', 'Intereses', 'C', 3),
            $cuenta('2.3', 'Inversión', 'A', 2),
        ]);
        $this->db->table('cuentasgastosccpetseleccionadas')->insert([$seleccionada('2.2.1', 'Intereses', '16'), $seleccionada('2.1.1.01', 'Sueldos', '16')]);
        $this->db->table('ccpetinicialgastosfun')->insert([
            ['cuenta' => '2.1.1.01', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF', 'vigencia' => '2026', 'producto_servicio' => '', 'valor' => 800, 'finalizar' => 'N'],
            ['cuenta' => '2.2.1', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF', 'vigencia' => '2026', 'producto_servicio' => '', 'valor' => 100, 'finalizar' => 'N'],
        ]);
        $this->db->table('ccpet_parametros_rubro')->insert(['tipo' => 'funcionamiento', 'cuenta' => 1, 'fuente' => 1, 'dependencia' => 1, 'vigencia' => 1, 'medio_pago' => 1, 'indicador' => 0, 'bpin' => 0, 'meta' => 0, 'subprograma' => 0]);
        $this->db->table('ccpet_parametros_rubro')->insert(['tipo' => 'ingreso', 'cuenta' => 1, 'fuente' => 1, 'dependencia' => 1, 'vigencia' => 1, 'medio_pago' => 1, 'indicador' => 0, 'bpin' => 0, 'meta' => 0, 'subprograma' => 0]);
        $this->db->table('configbasica')->insert(['meta' => 0]);

        $valor = fn (string $cuenta, string $fuente, float $valor, array $extra = []): array => [
            'cuenta' => $cuenta, 'fuente' => $fuente, 'seccion_presupuestal' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF',
            'vigencia' => '2026', 'producto_servicio' => '', 'valor' => $valor, 'finalizar' => 'N', ...$extra,
        ];
        $this->db->table('ccpetinicialing')->insert([
            $valor('1.1.01.01', '1.2.1', 1000),
            $valor('1.1.01.01', '1.3.2', 500),
            $valor('1.1.01.01', '1.2.1', 70, ['medio_pago' => 'SSF']),
            $valor('1.1.01.02-01', '1.2.1', 200),
            $valor('1.1.02.01', '1.2.1', 300, ['producto_servicio' => '83111']),
            $valor('1.1.01.09', '1.2.1', 40),
            $valor('1.1.01.01', '1.2.1', 900, ['seccion_presupuestal' => '21']),
            $valor('1.1.01.01', '1.2.1', 5, ['vigencia' => '2025']),
        ]);
    }

    private function query(CatalogoPresupuestal $catalogo = CatalogoPresupuestal::Ingresos): CapturaInicialQuery
    {
        return new CapturaInicialQuery($this->db, $catalogo);
    }

    private function recorder(CatalogoPresupuestal $catalogo = CatalogoPresupuestal::Ingresos): CapturaInicialRecorder
    {
        return new CapturaInicialRecorder($this->db, $this->query($catalogo));
    }

    private static function auditoria(int $modulo = 3): AuditContext
    {
        return new AuditContext($modulo, 40, 1, '10.0.0.1', '2026-12-20 10:00:00');
    }
}
