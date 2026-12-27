<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosDependencia;

use Illuminate\Database\Connection;
use Tests\Unit\Modules\Tesoreria\Egreso\PagoTables;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base desechable con lo que lee la ejecución por dependencia, vigencia
 * 2025. Dependencias activas 16 (Administración central) y 21 (Salud); la 9
 * está inactiva. ICLD es la fuente 1.2.1 y SGP la 1.3.2.
 *
 * Funcionamiento, dependencia 16, ICLD CSF:
 * - 2.1.1.01: inicial 1.500 (dos filas), adición 40 el 15 de enero y 100 el
 *   1 de marzo, crédito 30, CDP 800 el 1 de febrero liberado en 100 el 1 de
 *   mayo, RP 600, orden de pago 500 (y una anulada), pagada (y un egreso
 *   anulado);
 * - 2.1.1.02: inicial 300, reducción 20, contracrédito 30, CDP 200, RP de
 *   nómina 150 aprobada dos veces y reversado en 10, egreso de nómina 120 (y
 *   999 de un tipo que no cuenta).
 * Dependencia 21: 2.2.1.01 inicial 70. Dependencia 9 (inactiva): 2.1.1.01
 * inicial 55. Una adición de ingresos (1.1.01) sin BPIN.
 *
 * Inversión, dependencia 16, BPIN B1, programático 459903100: ICLD CSF meta
 * M1 inicial 1.000, CDP 900, RP 700, orden 600 pagada, egreso de nómina 40;
 * SGP SSF sin meta inicial 200; SGP CSF sin meta adición 400.
 */
trait EjecucionDependenciaDatabase
{
    use ThrowawayDatabase;
    use PagoTables;

    private Connection $db;

    private function dependenciaDatabase(): void
    {
        $this->createPagoTables($this->throwawayDatabase());
        $this->db = $this->throwawayConnection();
        $this->crearTablas($this->db);
        $db = $this->db;

        $db->table('admbloqueoanio')->insert([['anio' => '2025', 'bloqueado' => 'N']]);
        $db->table('configbasica')->insert(['meta' => 0]);
        $db->table('ccpet_parametros_rubro')->insert([
            ['tipo' => 'funcionamiento', 'cuenta' => 1, 'fuente' => 1, 'dependencia' => 1, 'vigencia' => 1, 'medio_pago' => 1, 'indicador' => 0, 'bpin' => 0, 'meta' => 0, 'subprograma' => 0],
            ['tipo' => 'inversion', 'cuenta' => 0, 'fuente' => 1, 'dependencia' => 1, 'vigencia' => 1, 'medio_pago' => 1, 'indicador' => 1, 'bpin' => 1, 'meta' => 1, 'subprograma' => 1],
        ]);
        $db->table('pptoseccion_presupuestal')->insert([
            ['id_seccion_presupuestal' => '16', 'nombre' => 'ADMINISTRACION CENTRAL', 'estado' => 'S'],
            ['id_seccion_presupuestal' => '21', 'nombre' => 'FONDO LOCAL DE SALUD', 'estado' => 'S'],
            ['id_seccion_presupuestal' => '9', 'nombre' => 'INACTIVA', 'estado' => 'N'],
        ]);
        $db->table('cuentasccpet')->insert([
            ['codigo' => '2', 'nombre' => 'Gastos', 'tipo' => 'A', 'version' => 2],
            ['codigo' => '2.1', 'nombre' => 'Funcionamiento', 'tipo' => 'A', 'version' => 2],
            ['codigo' => '2.1.1', 'nombre' => 'Gastos de personal', 'tipo' => 'A', 'version' => 2],
            ['codigo' => '2.1.1.01', 'nombre' => 'Sueldo básico', 'tipo' => 'C', 'version' => 2],
            ['codigo' => '2.1.1.02', 'nombre' => 'Primas', 'tipo' => 'C', 'version' => 2],
            ['codigo' => '2.2', 'nombre' => 'Deuda', 'tipo' => 'A', 'version' => 2],
            ['codigo' => '2.2.1.01', 'nombre' => 'Intereses', 'tipo' => 'C', 'version' => 2],
        ]);
        $db->table('ccpetsectores')->insert([['codigo' => '45', 'nombre' => 'GOBIERNO TERRITORIAL', 'version' => 1]]);
        $db->table('ccpetprogramas')->insert([['codigo' => '4599', 'nombre' => 'FORTALECIMIENTO', 'codigo_subprograma' => '1000', 'nombre_subprograma' => 'INTERSUBSECTORIAL', 'version' => 1]]);
        $db->table('ccpetproductos')->insert([['cod_producto' => '4599031', 'producto' => 'SERVICIO DE ARCHIVO', 'codigo_indicador' => '459903100', 'indicador_producto' => 'ARCHIVOS ORGANIZADOS', 'version' => 1]]);
        $db->table('ccpet_fuentes_cuipo')->insert([['codigo_fuente' => '1.2.1', 'nombre' => 'ICLD', 'version' => 2], ['codigo_fuente' => '1.3.2', 'nombre' => 'SGP', 'version' => 2]]);
        $db->table('ccpet_vigenciadelgasto')->insert([['codigo' => '1', 'nombre' => 'Vigencia actual', 'version' => 1]]);
        $db->table('ccpettipo_gasto')->insert([
            ['nombre' => 'Funcionamiento', 'inicio_cuenta' => '2.1', 'estado' => 'S'],
            ['nombre' => 'Deuda', 'inicio_cuenta' => '2.2', 'estado' => 'S'],
            ['nombre' => 'Inversion', 'inicio_cuenta' => '2.3', 'estado' => 'S'],
        ]);
        $db->table('ccpet_clasificadorgastos_cab')->insert([['id' => 4, 'nombre' => 'Nómina', 'estado' => 1], ['id' => 5, 'nombre' => 'Inactivo', 'estado' => 0]]);
        $db->table('ccpet_clasificadorgastos_det')->insert([
            ['id_clasificador' => 4, 'rubros' => '2.1.1.01-1.2.1-16-1-CSF', 'tipo' => 'C'],
            ['id_clasificador' => 4, 'rubros' => '459903100-B1-1.3.2-16-1-SSF', 'tipo' => 'C'],
            ['id_clasificador' => 4, 'rubros' => '2.1.1.02-1.2.1-16-1-CSF', 'tipo' => 'A'],
        ]);

        $fun = fn (string $cuenta, float $valor, array $mas = []): array => $mas + ['cuenta' => $cuenta, 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'valor' => $valor, 'vigencia' => '2025'];
        $db->table('ccpetinicialgastosfun')->insert([
            $fun('2.1.1.01', 1000, ['vigencia_gasto' => '1']),
            $fun('2.1.1.01', 500, ['vigencia_gasto' => '1']),
            $fun('2.1.1.02', 300, ['vigencia_gasto' => '1']),
            $fun('2.1.1.02', 999, ['vigencia_gasto' => '1', 'vigencia' => '2024']),
            $fun('2.2.1.01', 70, ['vigencia_gasto' => '1', 'seccion_presupuestal' => '21']),
            $fun('2.1.1.01', 55, ['vigencia_gasto' => '1', 'seccion_presupuestal' => '9']),
        ]);
        $mod = fn (string $cuenta, float $valor, string $fecha, array $mas = []): array => $fun($cuenta, $valor, $mas + ['codigo_vigenciag' => '1', 'fecha' => $fecha, 'bpim' => '', 'programatico' => '', 'meta' => '']);
        $db->table('ccpet_adiciones')->insert([
            $mod('2.1.1.01', 40, '2025-01-15'),
            $mod('2.1.1.01', 100, '2025-03-01'),
            $mod('1.1.01', 7000, '2025-03-01'),
            $mod('', 400, '2025-04-01', ['fuente' => '1.3.2', 'bpim' => 'B1', 'programatico' => '459903100']),
        ]);
        $db->table('ccpet_reducciones')->insert([$mod('2.1.1.02', 20, '2025-03-02')]);
        $db->table('ccpet_traslados')->insert([
            $mod('2.1.1.01', 30, '2025-03-03', ['tipo' => 'C']),
            $mod('2.1.1.02', 30, '2025-03-03', ['tipo' => 'R']),
        ]);

        $cab = fn (int $consecutivo, string $fecha, string $tipo = '201'): array => ['consvigencia' => $consecutivo, 'vigencia' => '2025', 'fecha' => $fecha, 'tipo_mov' => $tipo];
        $det = fn (int $consecutivo, string $cuenta, float $valor, string $tipo = '201', string $bpim = '', string $programatico = '', string $meta = ''): array => [
            'consvigencia' => $consecutivo, 'vigencia' => '2025', 'cuenta' => $cuenta, 'fuente' => '1.2.1', 'seccion_presupuestal' => '16',
            'codigo_vigenciag' => '1', 'medio_pago' => 'CSF', 'valor' => $valor, 'tipo_mov' => $tipo, 'bpim' => $bpim, 'indicador_producto' => $programatico, 'meta' => $meta,
        ];
        $db->table('ccpetcdp')->insert([$cab(1, '2025-02-01'), $cab(1, '2025-05-01', '401'), $cab(2, '2025-02-02'), $cab(4, '2025-02-05')]);
        $db->table('ccpetcdp_detalle')->insert([
            $det(1, '2.1.1.01', 800), $det(1, '2.1.1.01', 100, '401'),
            $det(2, '2.3.2.02', 900, '201', 'B1', '459903100', 'M1'),
            $det(4, '2.1.1.02', 200),
        ]);
        $db->table('ccpetrp')->insert([$cab(1, '2025-03-01'), $cab(2, '2025-03-02'), $cab(3, '2025-03-03'), $cab(3, '2025-07-01', '401')]);
        $db->table('ccpetrp_detalle')->insert([
            $det(1, '2.1.1.01', 600),
            $det(2, '2.3.2.02', 700, '201', 'B1', '459903100', 'M1'),
        ]);
        $db->table('ccpetrp_detalle')->insert([$det(3, '2.1.1.02', 150) + ['area' => null], $det(3, '2.1.1.02', 10, '401') + ['area' => null]]);
        $db->table('humnomina_aprobado')->insert([['id_rp' => 3, 'vigencia' => '2025', 'estado' => 'S'], ['id_rp' => 3, 'vigencia' => '2025', 'estado' => 'S']]);

        $db->table('tesoordenpago')->insert([
            ['id_orden' => 1, 'fecha' => '2025-04-01', 'estado' => 'S'],
            ['id_orden' => 2, 'fecha' => '2025-04-02', 'estado' => 'N'],
            ['id_orden' => 3, 'fecha' => '2025-04-03', 'estado' => 'S'],
        ]);
        $orden = fn (int $orden, string $cuenta, float $valor, string $bpim = '', string $programatico = '', string $meta = ''): array => [
            'id_orden' => $orden, 'cuentap' => $cuenta, 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'codigo_vigenciag' => '1',
            'medio_pago' => 'CSF', 'valor' => $valor, 'vigencia' => '2025', 'bpim' => $bpim, 'indicador_producto' => $programatico, 'meta' => $meta,
        ];
        $db->table('tesoordenpago_det')->insert([$orden(1, '2.1.1.01', 500), $orden(2, '2.1.1.01', 999), $orden(3, '2.3.2.02', 600, 'B1', '459903100', 'M1')]);
        $db->table('tesoegresos')->insert([
            ['id_egreso' => 1, 'id_orden' => 1, 'fecha' => '2025-05-01', 'estado' => 'S'],
            ['id_egreso' => 2, 'id_orden' => 3, 'fecha' => '2025-05-02', 'estado' => 'S'],
            ['id_egreso' => 3, 'id_orden' => 1, 'fecha' => '2025-05-03', 'estado' => 'N'],
        ]);
        $db->table('tesoegresosnomina')->insert([['id_egreso' => 1, 'fecha' => '2025-06-01', 'estado' => 'S']]);
        $nomina = fn (string $cuenta, float $valor, string $tipo, string $bpin = '', string $programatico = '', string $meta = ''): array => [
            'id_egreso' => 1, 'cuentap' => $cuenta, 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'vigencia_gasto' => '1',
            'medio_pago' => 'CSF', 'valordevengado' => $valor, 'tipo' => $tipo, 'bpin' => $bpin, 'indicador_producto' => $programatico, 'meta' => $meta,
        ];
        $db->table('tesoegresosnomina_det')->insert([
            $nomina('2.1.1.02', 120, 'SR'),
            $nomina('2.1.1.02', 999, 'SE'),
            $nomina('2.3.2.02', 40, 'SR', 'B1', '459903100', 'M1'),
        ]);

        $db->table('ccpproyectospresupuesto')->insert([['id' => 1, 'idunidadej' => '16', 'codigo' => 'B1', 'vigencia' => 2025, 'nombre' => 'Archivo central']]);
        $db->table('ccpproyectospresupuesto_productos')->insert([['codproyecto' => 1, 'subprograma' => '1000', 'indicador' => '459903100']]);
        $db->table('ccpproyectospresupuesto_presupuesto')->insert([
            ['codproyecto' => 1, 'id_fuente' => '1.2.1', 'medio_pago' => 'CSF', 'indicador_producto' => '459903100', 'vigencia_gasto' => '1', 'metas' => 'M1', 'valorcsf' => 1000, 'valorssf' => 0],
            ['codproyecto' => 1, 'id_fuente' => '1.3.2', 'medio_pago' => 'SSF', 'indicador_producto' => '459903100', 'vigencia_gasto' => '1', 'metas' => '', 'valorcsf' => 0, 'valorssf' => 200],
        ]);
    }

    private function crearTablas(Connection $db): void
    {
        $modificacion = fn (string $tabla, string $mas = ''): string => "CREATE TABLE {$tabla} (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(45) NOT NULL, fuente VARCHAR(45) NOT NULL,
            seccion_presupuestal VARCHAR(45) NOT NULL, codigo_vigenciag VARCHAR(5) NOT NULL, medio_pago VARCHAR(3) NOT NULL, valor DOUBLE NOT NULL, vigencia VARCHAR(4) NOT NULL,
            fecha DATE NOT NULL, bpim VARCHAR(50) NOT NULL DEFAULT '', programatico VARCHAR(20) NOT NULL DEFAULT '', meta VARCHAR(200) NOT NULL DEFAULT '', area VARCHAR(10) NULL{$mas})";
        $documento = fn (string $tabla): array => [
            "CREATE TABLE {$tabla} (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consvigencia INT NOT NULL, vigencia VARCHAR(4) NOT NULL, fecha DATE NOT NULL, tipo_mov VARCHAR(3) NOT NULL)",
            "CREATE TABLE {$tabla}_detalle (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consvigencia INT NOT NULL, vigencia VARCHAR(4) NOT NULL, cuenta VARCHAR(45) NOT NULL,
                fuente VARCHAR(45) NOT NULL, seccion_presupuestal VARCHAR(45) NOT NULL, codigo_vigenciag VARCHAR(5) NOT NULL, medio_pago VARCHAR(3) NOT NULL, valor DOUBLE NOT NULL,
                tipo_mov VARCHAR(3) NOT NULL, bpim VARCHAR(50) NOT NULL DEFAULT '', indicador_producto VARCHAR(20) NOT NULL DEFAULT '', meta VARCHAR(200) NOT NULL DEFAULT '', area VARCHAR(10) NULL)",
        ];
        foreach ([
            'CREATE TABLE admbloqueoanio (anio VARCHAR(4), bloqueado VARCHAR(1))',
            'CREATE TABLE pptoseccion_presupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_seccion_presupuestal VARCHAR(5), nombre VARCHAR(200), estado VARCHAR(1), vigencia INT NOT NULL DEFAULT 2026)',
            "CREATE TABLE cuentasccpet (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100) NOT NULL, nombre VARCHAR(600) NOT NULL, tipo VARCHAR(1) NOT NULL,
                version INT NOT NULL, codigo_auxiliar VARCHAR(100) NULL, nombre_auxiliar VARCHAR(1000) NULL, dependencia VARCHAR(5) NULL)",
            'CREATE TABLE cuentasingresosccpet (codigo VARCHAR(50), codigo_auxiliar VARCHAR(20), nombre VARCHAR(200), nombre_auxiliar VARCHAR(200), dependencia VARCHAR(5), tipo VARCHAR(1))',
            'CREATE TABLE configbasica (meta INT NOT NULL DEFAULT 0)',
            'CREATE TABLE ccpet_parametros_rubro (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, tipo VARCHAR(20) NOT NULL, cuenta INT NOT NULL, fuente INT NOT NULL,
                dependencia INT NOT NULL, vigencia INT NOT NULL, medio_pago INT NOT NULL, indicador INT NOT NULL, bpin INT NOT NULL, meta INT NOT NULL, subprograma INT NOT NULL)',
            'CREATE TABLE plan_banco_proyectos (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, bpin VARCHAR(50), objeto VARCHAR(300))',
            'CREATE TABLE ccpetsectores (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(10), nombre VARCHAR(200), version INT)',
            'CREATE TABLE ccpetprogramas (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(10), nombre VARCHAR(200), codigo_subprograma VARCHAR(10), nombre_subprograma VARCHAR(200), version INT)',
            'CREATE TABLE ccpetproductos (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cod_producto VARCHAR(10), producto VARCHAR(200), codigo_indicador VARCHAR(20), indicador_producto VARCHAR(200), version INT)',
            'CREATE TABLE ccpet_fuentes_cuipo (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo_fuente VARCHAR(50), nombre VARCHAR(200), version VARCHAR(5))',
            'CREATE TABLE ccpet_vigenciadelgasto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(5), nombre VARCHAR(200), version VARCHAR(5))',
            'CREATE TABLE ccpettipo_gasto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(100), inicio_cuenta VARCHAR(10), estado VARCHAR(1))',
            'CREATE TABLE ccpet_clasificadorgastos_cab (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(200), estado INT)',
            'CREATE TABLE ccpet_clasificadorgastos_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_clasificador INT, rubros VARCHAR(200), tipo VARCHAR(1))',
            "CREATE TABLE ccpetinicialgastosfun (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(45) NOT NULL, fuente VARCHAR(45) NOT NULL, seccion_presupuestal VARCHAR(45) NOT NULL,
                vigencia_gasto VARCHAR(5) NOT NULL, medio_pago VARCHAR(3) NOT NULL, vigencia VARCHAR(4) NOT NULL, valor DOUBLE NOT NULL, area VARCHAR(10) NULL)",
            $modificacion('ccpet_adiciones'),
            $modificacion('ccpet_reducciones'),
            $modificacion('ccpet_traslados', ", tipo VARCHAR(1) NOT NULL DEFAULT 'C'"),
            ...$documento('ccpetcdp'),
            ...$documento('ccpetrp'),
            'CREATE TABLE humnomina_aprobado (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_rp INT, vigencia VARCHAR(4), estado VARCHAR(1))',
            'CREATE TABLE tesoordenpago (id_orden INT PRIMARY KEY, fecha DATE, estado VARCHAR(1))',
            "CREATE TABLE tesoordenpago_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_orden INT, cuentap VARCHAR(45), fuente VARCHAR(45), seccion_presupuestal VARCHAR(45),
                codigo_vigenciag VARCHAR(5), medio_pago VARCHAR(3), valor DOUBLE, vigencia VARCHAR(4), bpim VARCHAR(50), indicador_producto VARCHAR(20), meta VARCHAR(200) NOT NULL DEFAULT '')",
            'CREATE TABLE tesoegresos (id_egreso INT PRIMARY KEY, id_orden INT, fecha DATE, estado VARCHAR(1))',
            'CREATE TABLE tesoegresosnomina (id_egreso INT PRIMARY KEY, fecha DATE, estado VARCHAR(1))',
            "CREATE TABLE tesoegresosnomina_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_egreso INT, cuentap VARCHAR(45), fuente VARCHAR(45), seccion_presupuestal VARCHAR(45),
                vigencia_gasto VARCHAR(5), medio_pago VARCHAR(3), valordevengado DOUBLE, tipo VARCHAR(3), bpin VARCHAR(50), indicador_producto VARCHAR(20), meta VARCHAR(200) NOT NULL DEFAULT '')",
            "CREATE TABLE ccpproyectospresupuesto (id INT PRIMARY KEY, idunidadej VARCHAR(2), codigo VARCHAR(50), vigencia INT, nombre VARCHAR(200), estado VARCHAR(1) NOT NULL DEFAULT 'S')",
            'CREATE TABLE ccpproyectospresupuesto_productos (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codproyecto INT, subprograma VARCHAR(5), indicador VARCHAR(11))',
            "CREATE TABLE ccpproyectospresupuesto_presupuesto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codproyecto INT, id_fuente VARCHAR(20), medio_pago VARCHAR(3),
                indicador_producto VARCHAR(11), vigencia_gasto VARCHAR(5), metas VARCHAR(20) NOT NULL DEFAULT '', valorcsf DOUBLE, valorssf DOUBLE, estado VARCHAR(1) NOT NULL DEFAULT 'S')",
        ] as $sql) {
            $db->statement($sql);
        }
    }
}
