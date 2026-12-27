<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\AuxiliarComprobantes;

use Illuminate\Database\Connection;
use Tests\Unit\Modules\Tesoreria\Egreso\PagoTables;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base desechable con lo que lee el auxiliar por comprobante, vigencia
 * 2025, dependencia 16, fuente 1.2.1, vigencia del gasto 1, CSF.
 *
 * Funcionamiento: el CDP 1 (1 de febrero) tiene 600 en 2.1.1.01 y 300 en
 * 2.1.1.02, y una reversión (1 de junio, cabecera 401) de 50 en una línea 401
 * y 30 en una 402. El CDP 2 es de la dependencia 160 (la legacy lo colaba con
 * `LIKE '%16%'`). Del CDP 1 salen el RP 1 (700, de la nómina 7, aprobada
 * también como 9) y el RP 2 (100, CPC 62151). Del RP 2, la orden 10 (100) y
 * la 11, anulada; la orden 10 se paga con el egreso 20 (y el 21, anulado). La
 * nómina 7 se paga con el egreso de nómina 30: 450 devengado (y 99 de tipo
 * SE).
 *
 * Inversión, BPIN B1 e indicador 1702001, cuenta 2.3.2.02: el CDP 5 (1 de
 * febrero) de 400 y el CDP 4 (10 de enero) de 250, reversado en 100 el 1 de
 * marzo.
 */
trait AuxiliarComprobantesDatabase
{
    use ThrowawayDatabase;
    use PagoTables;

    private Connection $db;

    private function comprobantesDatabase(): void
    {
        $this->createPagoTables($this->throwawayDatabase());
        $this->db = $this->throwawayConnection();
        $this->crearTablas($this->db);
        $db = $this->db;
        $insertar = function (string $tabla, array $filas) use ($db): void {
            foreach ($filas as $fila) {
                $db->table($tabla)->insert($fila);
            }
        };

        $db->table('cuentasccpet')->insert([
            ['codigo' => '2.1.1.01', 'nombre' => 'Sueldo viejo', 'version' => 1],
            ['codigo' => '2.1.1.01', 'nombre' => 'Sueldo', 'version' => 2],
            ['codigo' => '2.1.1.02', 'nombre' => 'Prima', 'version' => 2],
        ]);
        $db->table('ccpetservicios')->insert([['grupo' => '62151', 'titulo' => 'Comercio al por menor']]);
        $db->table('ccpet_fuentes_cuipo')->insert([['codigo_fuente' => '1.2.1', 'nombre' => 'ICLD']]);
        $db->table('pptoseccion_presupuestal')->insert([['id_seccion_presupuestal' => '16', 'nombre' => 'ADMINISTRACION CENTRAL']]);
        $db->table('ccpet_vigenciadelgasto')->insert([['codigo' => '1', 'nombre' => 'Vigencia actual']]);

        $cabecera = fn (int $numero, string $fecha, string $tipo = '201', array $mas = []): array => $mas + ['consvigencia' => $numero, 'vigencia' => '2025', 'fecha' => $fecha, 'tipo_mov' => $tipo, 'estado' => 'S'];
        $linea = fn (int $numero, string $cuenta, float $valor, array $mas = []): array => $mas + ['consvigencia' => $numero, 'vigencia' => '2025', 'cuenta' => $cuenta, 'fuente' => '1.2.1',
            'seccion_presupuestal' => '16', 'codigo_vigenciag' => '1', 'medio_pago' => 'CSF', 'valor' => $valor, 'tipo_mov' => '201', 'productoservicio' => '', 'bpim' => '', 'indicador_producto' => ''];
        $inversion = ['bpim' => 'B1', 'indicador_producto' => '1702001'];
        $insertar('ccpetcdp', [
            $cabecera(1, '2025-02-01', '201', ['objeto' => 'Sueldos']),
            $cabecera(1, '2025-06-01', '401', ['objeto' => 'Reversión']),
            $cabecera(2, '2025-03-01', '201', ['objeto' => 'Otra dependencia']),
            $cabecera(4, '2025-01-10', '201', ['objeto' => 'Vías enero']),
            $cabecera(4, '2025-03-01', '401', ['objeto' => 'Reversión vías']),
            $cabecera(5, '2025-02-01', '201', ['objeto' => 'Vías febrero']),
        ]);
        $insertar('ccpetcdp_detalle', [
            $linea(1, '2.1.1.01', 600),
            $linea(1, '2.1.1.02', 300),
            $linea(1, '2.1.1.01', 50, ['tipo_mov' => '401']),
            $linea(1, '2.1.1.02', 30, ['tipo_mov' => '402']),
            $linea(2, '2.1.1.01', 999, ['seccion_presupuestal' => '160']),
            $linea(4, '2.3.2.02', 250, $inversion),
            $linea(4, '2.3.2.02', 100, ['tipo_mov' => '401'] + $inversion),
            $linea(5, '2.3.2.02', 400, $inversion),
        ]);
        $insertar('ccpetrp', [
            $cabecera(1, '2025-02-05', '201', ['idcdp' => 1, 'detalle' => 'Nómina de febrero']),
            $cabecera(2, '2025-04-01', '201', ['idcdp' => 1, 'detalle' => 'Compra']),
        ]);
        $insertar('ccpetrp_detalle', [
            $linea(1, '2.1.1.01', 500),
            $linea(1, '2.1.1.02', 200),
            $linea(2, '2.1.1.01', 100, ['productoservicio' => '62151']),
        ]);
        $db->table('humnomina_aprobado')->insert([
            ['id_nom' => 7, 'id_rp' => 1, 'vigencia' => '2025', 'estado' => 'S'],
            ['id_nom' => 9, 'id_rp' => 1, 'vigencia' => '2025', 'estado' => 'S'],
        ]);
        $db->table('hum_nom_cdp_rp')->insert([['nomina' => 7, 'cdp' => 1, 'rp' => 1, 'vigencia' => '2025']]);

        $db->table('tesoordenpago')->insert([
            ['id_orden' => 10, 'vigencia' => '2025', 'id_rp' => 2, 'fecha' => '2025-04-05', 'estado' => 'S', 'tipo_mov' => '201', 'conceptorden' => 'Compra de papelería'],
            ['id_orden' => 11, 'vigencia' => '2025', 'id_rp' => 2, 'fecha' => '2025-04-06', 'estado' => 'N', 'tipo_mov' => '201', 'conceptorden' => 'Anulada'],
        ]);
        $orden = fn (int $orden, float $valor): array => ['id_orden' => $orden, 'cuentap' => '2.1.1.01', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'codigo_vigenciag' => '1',
            'medio_pago' => 'CSF', 'valor' => $valor, 'vigencia' => '2025', 'tipo_mov' => '201', 'productoservicio' => '62151', 'bpim' => '', 'indicador_producto' => ''];
        $db->table('tesoordenpago_det')->insert([$orden(10, 100), $orden(11, 40)]);
        $db->table('tesoegresos')->insert([
            ['id_egreso' => 20, 'id_orden' => 10, 'vigencia' => '2025', 'fecha' => '2025-04-10', 'estado' => 'S', 'tipo_mov' => '201', 'concepto' => 'Pago papelería'],
            ['id_egreso' => 21, 'id_orden' => 10, 'vigencia' => '2025', 'fecha' => '2025-04-11', 'estado' => 'N', 'tipo_mov' => '201', 'concepto' => 'Anulado'],
        ]);
        $db->table('tesoegresosnomina')->insert([['id_egreso' => 30, 'id_orden' => 7, 'vigencia' => '2025', 'fecha' => '2025-02-20', 'estado' => 'S', 'concepto' => 'Pago nómina febrero']]);
        $nomina = fn (float $valor, string $tipo): array => ['id_egreso' => 30, 'cuentap' => '2.1.1.01', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'vigencia_gasto' => '1',
            'medio_pago' => 'CSF', 'valordevengado' => $valor, 'tipo' => $tipo, 'productoservicio' => '', 'bpin' => '', 'indicador_producto' => ''];
        $db->table('tesoegresosnomina_det')->insert([$nomina(450, 'SR'), $nomina(99, 'SE')]);
    }

    private function crearTablas(Connection $db): void
    {
        $documento = fn (string $tabla, string $columnas): array => [
            "CREATE TABLE {$tabla} (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consvigencia INT NOT NULL, vigencia VARCHAR(4) NOT NULL, fecha DATE NOT NULL,
                tipo_mov VARCHAR(3) NOT NULL, estado VARCHAR(1) NOT NULL, {$columnas})",
            "CREATE TABLE {$tabla}_detalle (id_cdpdetalle INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consvigencia INT NOT NULL, vigencia VARCHAR(4) NOT NULL,
                cuenta VARCHAR(45) NOT NULL, fuente VARCHAR(45) NOT NULL, seccion_presupuestal VARCHAR(45) NOT NULL, codigo_vigenciag VARCHAR(5) NOT NULL,
                medio_pago VARCHAR(3) NOT NULL, valor DOUBLE NOT NULL, tipo_mov VARCHAR(3) NOT NULL, productoservicio VARCHAR(50) NOT NULL, bpim VARCHAR(50) NOT NULL,
                indicador_producto VARCHAR(20) NOT NULL)",
        ];
        foreach ([
            'CREATE TABLE cuentasccpet (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100), nombre VARCHAR(200), version INT)',
            'CREATE TABLE ccpetservicios (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, grupo VARCHAR(30), titulo VARCHAR(200))',
            'CREATE TABLE ccpetbienestransportables (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, grupo VARCHAR(30), titulo VARCHAR(200))',
            'CREATE TABLE ccpet_fuentes_cuipo (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo_fuente VARCHAR(50), nombre VARCHAR(200))',
            'CREATE TABLE pptoseccion_presupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_seccion_presupuestal VARCHAR(5), nombre VARCHAR(200))',
            'CREATE TABLE ccpet_vigenciadelgasto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(5), nombre VARCHAR(200))',
            ...$documento('ccpetcdp', "objeto VARCHAR(200) NOT NULL DEFAULT ''"),
            ...$documento('ccpetrp', "idcdp INT NOT NULL DEFAULT 0, detalle VARCHAR(200) NOT NULL DEFAULT ''"),
            'CREATE TABLE humnomina_aprobado (id_aprob INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_nom INT, id_rp INT, vigencia VARCHAR(4), estado VARCHAR(1))',
            'CREATE TABLE hum_nom_cdp_rp (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nomina INT, cdp INT, rp INT, vigencia VARCHAR(4))',
            'CREATE TABLE tesoordenpago (id_orden INT, vigencia VARCHAR(4), id_rp INT, fecha DATE, estado VARCHAR(1), tipo_mov VARCHAR(3), conceptorden VARCHAR(200))',
            "CREATE TABLE tesoordenpago_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_orden INT, cuentap VARCHAR(45), fuente VARCHAR(45), seccion_presupuestal VARCHAR(45),
                codigo_vigenciag VARCHAR(5), medio_pago VARCHAR(3), valor DOUBLE, vigencia VARCHAR(4), tipo_mov VARCHAR(3), productoservicio VARCHAR(50), bpim VARCHAR(50),
                indicador_producto VARCHAR(20))",
            'CREATE TABLE tesoegresos (id_egreso INT, id_orden INT, vigencia VARCHAR(4), fecha DATE, estado VARCHAR(1), tipo_mov VARCHAR(3), concepto VARCHAR(200))',
            'CREATE TABLE tesoegresosnomina (id_egreso INT PRIMARY KEY, id_orden INT, vigencia VARCHAR(4), fecha DATE, estado VARCHAR(1), concepto VARCHAR(200))',
            "CREATE TABLE tesoegresosnomina_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_egreso INT, cuentap VARCHAR(45), fuente VARCHAR(45), seccion_presupuestal VARCHAR(45),
                vigencia_gasto VARCHAR(5), medio_pago VARCHAR(3), valordevengado DOUBLE, tipo VARCHAR(3), productoservicio VARCHAR(50), bpin VARCHAR(50), indicador_producto VARCHAR(20))",
        ] as $sql) {
            $db->statement($sql);
        }
    }
}
