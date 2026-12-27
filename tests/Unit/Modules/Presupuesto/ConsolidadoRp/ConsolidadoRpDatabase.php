<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ConsolidadoRp;

use Illuminate\Database\Connection;
use Tests\Unit\Modules\Tesoreria\Egreso\PagoTables;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base desechable con lo que lee el reporte de compromisos. Todo es de la
 * dependencia 16, fuente 1.2.1, vigencia del gasto 1 y CSF, salvo lo dicho:
 *
 * - RP 1 de 2025 (1 de febrero, CDP 11, tercero 123 JUAN PEREZ): 600 y 400 en
 *   2.1.1.01; reversado en 50 (junio, cabecera 401 con línea 402) y con otra
 *   línea de 300 en 2.1.1.02, de la dependencia 160. Orden 10 de 500, pagada
 *   en 200 y 300 con el egreso 20, grabado con vigencia 2026; orden 11
 *   anulada; egreso 20 con una fila de reversión 401 sin estado; orden 12 de
 *   30, de 2026.
 * - RP 2 de 2025 (marzo, tercero 999, que no existe), de la nómina 7,
 *   aprobada dos veces: 700 en 2.1.1.01, reversado en 100; egreso de nómina
 *   de 450 devengado y 99 de tipo SE.
 * - RP 3 de 2025 (abril), inversión B1 con meta 5: 800, orden 13 de 800 y
 *   egreso de 800.
 * - RP 1 de 2026 (enero): 90 en 2.1.1.01.
 */
trait ConsolidadoRpDatabase
{
    use ThrowawayDatabase;
    use PagoTables;

    private Connection $db;

    private function consolidadoDatabase(): void
    {
        $this->createPagoTables($this->throwawayDatabase());
        $this->db = $this->throwawayConnection();
        $this->crearTablas();
        $insertar = function (string $tabla, array $filas): void {
            foreach ($filas as $fila) {
                $this->db->table($tabla)->insert($fila);
            }
        };

        $insertar('configbasica', [['meta' => 0]]);
        $insertar('ccpettipo_gasto', [
            ['inicio_cuenta' => '2.3', 'nombre' => 'Inversion', 'estado' => 'S'],
            ['inicio_cuenta' => '2.1', 'nombre' => 'Funcionamiento', 'estado' => 'S'],
            ['inicio_cuenta' => '2.9', 'nombre' => 'Vieja', 'estado' => 'N'],
        ]);
        $insertar('ccpet_vigenciadelgasto', [['codigo' => '1', 'nombre' => 'Vigencia actual']]);
        $insertar('ccpet_fuentes_cuipo', [['codigo_fuente' => '1.2.1', 'nombre' => 'ICLD']]);
        $insertar('pptoseccion_presupuestal', [
            ['id_seccion_presupuestal' => '16', 'nombre' => 'ADMINISTRACION', 'estado' => 'S'],
            ['id_seccion_presupuestal' => '160', 'nombre' => 'OTRA', 'estado' => 'S'],
        ]);
        $insertar('cuentasccpet', [
            ['codigo' => '2.1.1.01', 'nombre' => 'Sueldo', 'tipo' => 'C'],
            ['codigo' => '2.1.1.02', 'nombre' => 'Prima', 'tipo' => 'C'],
        ]);
        $insertar('ccpproyectospresupuesto', [['codigo' => 'B1', 'nombre' => 'Vías']]);
        $insertar('ccpetprogramas', [['codigo' => '1702', 'codigo_subprograma' => '1100']]);
        $insertar('terceros', [['cedulanit' => '123', 'razonsocial' => '', 'nombre1' => 'JUAN', 'nombre2' => '', 'apellido1' => 'PEREZ', 'apellido2' => '']]);

        $rubro = ['fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'codigo_vigenciag' => '1', 'medio_pago' => 'CSF'];
        $rp = fn (int $numero, string $fecha, string $tipo = '201', string $tercero = '123'): array => ['consvigencia' => $numero, 'vigencia' => substr($fecha, 0, 4),
            'fecha' => $fecha, 'tipo_mov' => $tipo, 'idcdp' => $numero + 10, 'tercero' => $tercero, 'detalle' => 'Objeto '.$numero, 'contrato' => 'C-'.$numero];
        $linea = fn (int $numero, string $cuenta, float $valor, array $mas = []): array => $mas + $rubro + ['consvigencia' => $numero, 'vigencia' => '2025', 'cuenta' => $cuenta, 'valor' => $valor, 'tipo_mov' => '201'];
        $inversion = ['bpim' => 'B1', 'indicador_producto' => '1702001000', 'meta' => '5'];
        $insertar('ccpetrp', [
            $rp(1, '2025-02-01'), $rp(1, '2025-06-01', '401'), $rp(2, '2025-03-01', '201', '999'), $rp(2, '2025-07-01', '401'), $rp(3, '2025-04-01'), $rp(1, '2026-01-15'),
        ]);
        $insertar('ccpetrp_detalle', [
            $linea(1, '2.1.1.01', 600), $linea(1, '2.1.1.01', 400), $linea(1, '2.1.1.01', 50, ['tipo_mov' => '402']), $linea(1, '2.1.1.02', 300, ['seccion_presupuestal' => '160']),
            $linea(2, '2.1.1.01', 700), $linea(2, '2.1.1.01', 100, ['tipo_mov' => '401']),
            $linea(3, '2.3.2.02', 800, $inversion),
            $linea(1, '2.1.1.01', 90, ['vigencia' => '2026']),
        ]);

        $orden = fn (int $numero, string $fecha, int $rp, string $estado = 'P'): array => ['id_orden' => $numero, 'vigencia' => substr($fecha, 0, 4), 'fecha' => $fecha, 'id_rp' => $rp, 'estado' => $estado, 'tipo_mov' => '201'];
        $lineaOrden = fn (int $numero, string $cuenta, float $valor, array $mas = []): array => $mas + $rubro + ['id_orden' => $numero, 'vigencia' => '2025', 'cuentap' => $cuenta, 'valor' => $valor];
        $insertar('tesoordenpago', [$orden(10, '2025-05-01', 1), $orden(11, '2025-05-02', 1, 'N'), $orden(12, '2026-02-01', 1), $orden(13, '2025-05-03', 3)]);
        $insertar('tesoordenpago_det', [
            $lineaOrden(10, '2.1.1.01', 200), $lineaOrden(10, '2.1.1.01', 300), $lineaOrden(11, '2.1.1.01', 40), $lineaOrden(12, '2.1.1.01', 30, ['vigencia' => '2026']),
            $lineaOrden(13, '2.3.2.02', 800, $inversion),
        ]);
        $insertar('tesoegresos', [
            ['id_egreso' => 20, 'id_orden' => 10, 'vigencia' => '2026', 'fecha' => '2025-05-10', 'estado' => 'S', 'tipo_mov' => '201'],
            ['id_egreso' => 19, 'id_orden' => 10, 'vigencia' => '2025', 'fecha' => '2025-05-09', 'estado' => 'R', 'tipo_mov' => '201'],
            ['id_egreso' => 19, 'id_orden' => 10, 'vigencia' => '', 'fecha' => '2025-05-09', 'estado' => '', 'tipo_mov' => '401'],
            ['id_egreso' => 21, 'id_orden' => 13, 'vigencia' => '2025', 'fecha' => '2025-05-11', 'estado' => 'S', 'tipo_mov' => '201'],
        ]);
        $insertar('humnomina_aprobado', [
            ['id_nom' => 7, 'id_rp' => 2, 'vigencia' => '2025', 'estado' => 'S', 'id_solicitud' => 0],
            ['id_nom' => 7, 'id_rp' => 2, 'vigencia' => '2025', 'estado' => 'S', 'id_solicitud' => 0],
        ]);
        $insertar('tesoegresosnomina', [['id_egreso' => 30, 'id_orden' => 7, 'fecha' => '2025-03-20', 'estado' => 'S', 'version' => 0]]);
        $nomina = fn (float $valor, string $tipo): array => ['id_egreso' => 30, 'id_orden' => 7, 'tipo' => $tipo, 'cuentap' => '2.1.1.01', 'valordevengado' => $valor, 'estado' => 'S',
            'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'vigencia_gasto' => '1', 'medio_pago' => 'CSF'];
        $insertar('tesoegresosnomina_det', [$nomina(450, 'SR'), $nomina(99, 'SE')]);
    }

    /**
     * Una configuración distinta de la de por defecto: funcionamiento con
     * cuenta y dependencia; inversión sin indicador y con todo lo demás.
     */
    private function configurarRubros(): void
    {
        $this->db->statement('DROP TABLE ccpet_parametros_rubro');
        $this->db->statement('CREATE TABLE ccpet_parametros_rubro (tipo VARCHAR(20), cuenta INT, fuente INT, dependencia INT, vigencia INT, medio_pago INT, indicador INT, bpin INT, meta INT, subprograma INT)');
        $this->db->table('ccpet_parametros_rubro')->insert([
            ['tipo' => 'funcionamiento', 'cuenta' => 1, 'fuente' => 0, 'dependencia' => 1, 'vigencia' => 0, 'medio_pago' => 0, 'indicador' => 0, 'bpin' => 0, 'meta' => 0, 'subprograma' => 0],
            ['tipo' => 'inversion', 'cuenta' => 0, 'fuente' => 1, 'dependencia' => 1, 'vigencia' => 1, 'medio_pago' => 1, 'indicador' => 0, 'bpin' => 1, 'meta' => 1, 'subprograma' => 0],
        ]);
    }

    private function crearTablas(): void
    {
        $rubro = "bpim VARCHAR(50) NOT NULL DEFAULT '', indicador_producto VARCHAR(50) NOT NULL DEFAULT '', fuente VARCHAR(30) NOT NULL, seccion_presupuestal VARCHAR(10) NOT NULL,
            medio_pago VARCHAR(3) NOT NULL, productoservicio VARCHAR(50) NOT NULL DEFAULT '', meta VARCHAR(200) NOT NULL DEFAULT ''";
        $cuentas = "(codigo VARCHAR(50), codigo_auxiliar VARCHAR(20) DEFAULT '', nombre VARCHAR(200), nombre_auxiliar VARCHAR(200) DEFAULT '', dependencia VARCHAR(5) DEFAULT '', tipo VARCHAR(1))";
        foreach ([
            'CREATE TABLE configbasica (meta INT NOT NULL)',
            'CREATE TABLE ccpet_parametros_rubro (tipo VARCHAR(20))',
            'CREATE TABLE ccpettipo_gasto (inicio_cuenta VARCHAR(10), nombre VARCHAR(100), estado VARCHAR(1))',
            'CREATE TABLE ccpet_vigenciadelgasto (codigo VARCHAR(5), nombre VARCHAR(100))',
            'CREATE TABLE ccpet_fuentes_cuipo (codigo_fuente VARCHAR(30), nombre VARCHAR(200))',
            'CREATE TABLE pptoseccion_presupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_seccion_presupuestal VARCHAR(5), nombre VARCHAR(200), estado VARCHAR(1), vigencia INT NOT NULL DEFAULT 2026)',
            "CREATE TABLE cuentasccpet {$cuentas}",
            "CREATE TABLE cuentasingresosccpet {$cuentas}",
            'CREATE TABLE ccpproyectospresupuesto (codigo VARCHAR(50), nombre VARCHAR(200))',
            'CREATE TABLE plan_banco_proyectos (id INT, bpin VARCHAR(50), objeto VARCHAR(300))',
            'CREATE TABLE ccpetprogramas (codigo VARCHAR(4), codigo_subprograma VARCHAR(4))',
            'CREATE TABLE ccpetproductos (codigo_indicador VARCHAR(11), indicador_producto VARCHAR(300))',
            'CREATE TABLE terceros (cedulanit VARCHAR(20), razonsocial VARCHAR(200), nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), persona INT NOT NULL DEFAULT 2)',
            'CREATE TABLE ccpetrp (consvigencia SMALLINT, vigencia VARCHAR(4), fecha DATE, tipo_mov VARCHAR(3), idcdp SMALLINT, tercero VARCHAR(30), detalle VARCHAR(400), contrato VARCHAR(10))',
            "CREATE TABLE ccpetrp_detalle (id_cdpdetalle INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consvigencia SMALLINT, vigencia VARCHAR(4), cuenta VARCHAR(30), valor DOUBLE, tipo_mov VARCHAR(3),
                codigo_vigenciag VARCHAR(50) NOT NULL, {$rubro})",
            'CREATE TABLE tesoordenpago (id_orden FLOAT, vigencia VARCHAR(4), fecha DATE, id_rp INT, estado VARCHAR(1), tipo_mov VARCHAR(3))',
            "CREATE TABLE tesoordenpago_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_orden FLOAT, vigencia VARCHAR(4), cuentap VARCHAR(40), valor DOUBLE, codigo_vigenciag VARCHAR(50) NOT NULL, {$rubro})",
            'CREATE TABLE tesoegresos (id_egreso DOUBLE, id_orden DOUBLE, vigencia VARCHAR(4), fecha DATE, estado VARCHAR(1), tipo_mov VARCHAR(3), concepto VARCHAR(300) DEFAULT \'\')',
            'CREATE TABLE humnomina_aprobado (id_aprob INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_nom INT, id_rp INT, vigencia VARCHAR(4), estado VARCHAR(1), id_solicitud INT)',
            'CREATE TABLE tesoegresosnomina (id_egreso INT, id_orden INT, fecha DATE, estado VARCHAR(1), version INT, concepto VARCHAR(500) DEFAULT \'\')',
            'CREATE TABLE tesoegresosnomina_det (id_egreso INT, id_orden DOUBLE, tipo VARCHAR(2), cuentap VARCHAR(40), valordevengado DOUBLE, estado VARCHAR(1), vigencia_gasto VARCHAR(10) NOT NULL, '
                .str_replace('bpim', 'bpin', $rubro).')',
        ] as $sql) {
            $this->db->statement($sql);
        }
    }
}
